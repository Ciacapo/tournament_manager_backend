<?php

namespace App\Models;

use App\Traits\WithValidate;
use App\Database\DB;
use App\Models\Team;
use App\Models\Tournament;

class TournamentTeam extends BaseModel
{

    use WithValidate;

    public ?int $team_id = null;
    public ?int $tournament_id = null;
    public ?string $team_state = null;

    /**
     * Nome della collection
     */

    protected static ?string $table = "tournament_teams";

    public function __construct(array $data = [])
    {
        parent::__construct($data);
    }

    protected static function validationRules(): array
    {
        return [
            "team_id" => ["required", "numeric", function ($field, $value, $data) {
                if ($value !== null && $value !== "") {
                    $team = Team::find((int)$value);
                    if ($team === null) {
                        return "La squadra selezionata non esiste";
                    }
                }
            }],
            "tournament_id" => ["required", "numeric", function ($field, $value, $data) {
                if ($value !== null && $value !== "") {
                    $team = Tournament::find((int)$value);
                    if ($team === null) {
                        return "Il torneo selezionato non esiste";
                    }
                }
            }],
            "team_state" => ["required", function ($field, $value) {
                if (!in_array($value, ['in_game', 'eliminated'])) {
                    return "Stato squadra non valido";
                }
            }],
        ];
    }

    // RELAZIONI CON ALTRE TABELLE
    public function team()
    {
        return $this->belongsTo(Team::class, 'team_id');
    }
    public function tournament()
    {
        return $this->belongsTo(Tournament::class, 'tournament_id');
    }
    public static function findByTournamentAndTeam(int $team_id, int $tournament_id): ?static
    {
        $result = DB::select(
            "SELECT * FROM " . static::getTableName() . " WHERE team_id = :team_id AND tournament_id = :tournament_id",
            [
                'team_id' => $team_id,
                'tournament_id' => $tournament_id
            ]
        );
        return !empty($result) ? new static($result[0]) : null;
    }
    public function save(): void
    {
        $existing = static::findByTournamentAndTeam($this->team_id, $this->tournament_id);
        $bindings = array_filter($this->toArray(), fn($key) => $key !== 'id' && $key !== 'created_at' && $key !== 'updated_at', ARRAY_FILTER_USE_KEY);
        $columns = array_keys($bindings);
        $placeholders = array_map(fn($col) => ":$col", $columns);

        if ($existing === null) {
            //INSERT
            DB::insert("INSERT INTO " . static::getTableName() . "(" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")", $bindings);
        } else {
            //UPDATE
            $bindings['updated_at'] = date('Y-m-d H:i:s');
            $updateColumns = ['team_state', 'updated_at'];
            $columnWithValues = array_map(fn($col) => "{$col} = :{$col}", $updateColumns);
            DB::update("UPDATE " . static::getTableName() . " SET " . implode(', ', $columnWithValues) . " WHERE team_id = :team_id AND tournament_id = :tournament_id", $bindings);
        }
    }
    public function delete(): int
    {
        return DB::delete(
            "DELETE FROM " . static::getTableName() . " WHERE team_id = :team_id AND tournament_id = :tournament_id",
            [
                "team_id" => $this->team_id,
                "tournament_id" => $this->tournament_id
            ]
        );
    }

    // GESTIONE DELLE LOGICHE-----------------------------


    // Verifico se la squadra è ancora attiva nel torneo

    public function isActive(): bool
    {
        return $this->team_state === 'in_game';
    }

    // Veririco se la squadra può giocare una partita
    // controllando sia lo stato nel torneo e sia l'eventuale soft-delete
    public function canPlay(): bool
    {
        if ($this->team_state !== 'in_game') {
            return false;
        }

        $team = Team::find($this->team_id);
        if ($team === null) {
            return false;
        }

        if ($team->deleted_at !== null) {
            return false;
        }

        return true;
    }


    // Eliminazione della squadra dal torneo impedendo eliminazioni multiple

    public function eliminate(): void
    {
        if ($this->team_state === 'eliminated') {
            throw new \Exception("La squadra è già stata eliminata");
        }

        $this->team_state = 'eliminated';
        $this->save();
    }


    // Mi assicuro dell'avanzamento della squadra al torneo, un controllo in più perché già funziona tramite il model Game
    public function advance(): void
    {
        if ($this->team_state !== 'in_game') {
            throw new \Exception("La squadra non può avanzare perché non è attiva");
        }

        $this->save();
    }


    // Verifico tutte le squadre ancora attive nel torneo
    public static function getActiveTeams(int $tournamentId): array
    {
        $results = DB::select(
            "SELECT * FROM " . static::getTableName() . " 
         WHERE tournament_id = :tournament_id AND team_state = 'in_game'",
            ['tournament_id' => $tournamentId]
        );

        return array_map(fn($row) => new static($row), $results);
    }
}
