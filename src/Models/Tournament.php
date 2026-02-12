<?php

namespace App\Models;

use App\Traits\WithValidate;
use App\Models\Team;
use App\Models\Game;
use App\Models\TournamentTeam;

class Tournament extends BaseModel
{

    use WithValidate;

    public ?string $name_tournament = null;
    public ?string $date_tournament = null;
    public ?string $place = null;
    public ?int $tournament_winner_team_id = null;
    public ?string $tournament_state = null;


    /**
     * Nome della collection
     */
    protected static ?string $table = "tournaments";

    public function __construct(array $data = [])
    {
        parent::__construct($data);
    }

    protected static function validationRules(): array
    {
        return [
            "name_tournament" => ["required", "min:1", "max:50"],
            "date_tournament" => ["required", "min:1", "max:50"],
            "place" => ["required", "min:1", "max:50"],
            "tournament_state" => ["required", function ($field, $value) {
                if (!in_array($value, ['setup', 'in_progress', 'concluded'])) {
                    return "Stato torneo non valido";
                }
            }],
            "tournament_winner_team_id" => ["nullable", "numeric", function ($field, $value, $data) {
                if ($value !== null && $value !== "") {
                    $team = Team::find((int)$value);
                    if ($team === null) {
                        return "La squadra selezionata non esiste";
                    }
                }
            }]
        ];
    }

    // RELAZIONI CON ALTRE TABELLE
    public function winner()
    {
        return $this->belongsTo(Team::class, "tournament_winner_team_id");
    }

    // GESTIONE DELLE LOGICHE-----------------------------

    // Verifico che il torneo possa startare avendo almeno 8 squadre attive

    public function canStart(): bool
    {
        if ($this->tournament_state !== 'setup') {
            return false;
        }

        $teams = TournamentTeam::getActiveTeams($this->id);

        return count($teams) >= 8;
    }

    // Avvio il torneo
    public function start(): void
    {
        if (!$this->canStart()) {
            throw new \Exception("Il torneo non può essere avviato");
        }

        $this->tournament_state = 'in_progress';
        $this->update([
            'tournament_state' => 'in_progress'
        ]);
    }

    public function generateBracket(): void
    {
        // Recupero le squadre iscritte attive
        $teams = TournamentTeam::where('tournament_id', $this->id);

        if (count($teams) !== 8) {
            throw new \Exception("Il torneo deve avere esattamente 8 squadre per generare il bracket");
        }

        // Ordino le squadre random
        shuffle($teams);

        // Primo round: 4 partite dei quarti
        $round1 = [];
        for ($i = 0; $i < 4; $i++) {
            $teamA = $teams[$i * 2]->team_id;
            $teamB = $teams[$i * 2 + 1]->team_id;

            $round1[$i] = Game::create([
                'id_tournament' => $this->id,
                'round' => '1',
                'game_state' => 'scheduled',
                'team_a_id' => $teamA,
                'team_b_id' => $teamB,
                'next_game_id' => null,
                'next_slot' => null
            ]);
        }

        // Secondo round semifinali
        $round2 = [];
        for ($i = 0; $i < 2; $i++) {
            $round2[$i] = Game::create([
                'id_tournament' => $this->id,
                'round' => '2',
                'game_state' => 'scheduled',
                'team_a_id' => null,
                'team_b_id' => null,
                'next_game_id' => null,
                'next_slot' => null
            ]);
        }

        // Collegamento round 1 -> round 2
        for ($i = 0; $i < 4; $i++) {
            $nextGame = $round2[intdiv($i, 2)];
            $slot = ($i % 2 === 0) ? 'A' : 'B';

            $round1[$i]->update([
                'next_game_id' => $nextGame->id,
                'next_slot' => $slot
            ]);
        }

        // Terzo round finale
        $final = Game::create([
            'id_tournament' => $this->id,
            'round' => '3',
            'game_state' => 'scheduled',
            'team_a_id' => null,
            'team_b_id' => null,
            'next_game_id' => null,
            'next_slot' => null
        ]);

        // Collegamento semifinali -> finale
        for ($i = 0; $i < 2; $i++) {
            $slot = ($i === 0) ? 'A' : 'B';
            $round2[$i]->update([
                'next_game_id' => $final->id,
                'next_slot' => $slot
            ]);
        }
    }

    // Verifico se il torneo è concluso controllando le squadre attive rimaste
    public function isFinished(): bool
    {
        $activeTeams = TournamentTeam::getActiveTeams($this->id);
        return count($activeTeams) === 1;
    }


    // Concludo il torneo e assegno il vincitore tramite l'unica squadra attiva rimasta
    public function conclude(): void
    {
        if (!$this->isFinished()) {
            throw new \Exception("Il torneo non è ancora concluso");
        }

        $winnerTT = TournamentTeam::getActiveTeams($this->id)[0];

        $this->tournament_winner_team_id = $winnerTT->team_id;
        $this->tournament_state = 'concluded';

        $this->update([
            'tournament_state' => 'concluded',
            'tournament_winner_team_id' => $this->tournament_winner_team_id
        ]);
    }
}
