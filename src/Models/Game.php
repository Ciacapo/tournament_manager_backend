<?php

namespace App\Models;

use App\Traits\WithValidate;
use App\Models\Team;
use App\Models\TournamentTeam;
use App\Models\Tournament;

class Game extends BaseModel
{

    use WithValidate;

    public ?string $round = null;
    public ?string $game_state = null;
    public ?int $next_game_id = null;
    public ?string $next_slot = null;
    public ?int $team_a_id = null;
    public ?int $team_b_id = null;
    public ?int $game_winner_team_id = null;
    public ?int $id_tournament = null;


    /**
     * Nome della collection
     */
    protected static ?string $table = "games";

    public function __construct(array $data = [])
    {
        parent::__construct($data);
    }

    protected static function validationRules(): array
    {
        return [
            "round" => ["required", "min:1", "max:20"],
            "game_state" => ["required", function ($field, $value) {
                if (!in_array($value, ['scheduled', 'played'])) {
                    return "Stato partita non valido";
                }
            }],
            "next_game_id" => ["nullable", "numeric", function ($field, $value, $data) {
                if ($value !== null && $value !== "") {
                    $game = Game::find((int)$value);
                    if ($game === null) {
                        return "La partita selezionata non esiste";
                    }
                }
            }],
            "next_slot" => [
                function ($field, $value, $data) {
                    if (!empty($data['next_game_id'])) {
                        if (empty($value)) {
                            return "Il campo next_slot è obbligatorio";
                        }

                        if (!in_array($value, ['A', 'B'])) {
                            return "Stato slot non valido";
                        }
                    }
                }
            ],
            "team_a_id" => ["nullable", "numeric", function ($field, $value, $data) {
                if ($value !== null && $value !== "") {
                    $team = Team::find((int)$value);
                    if ($team === null) {
                        return "La squadra selezionata non esiste";
                    }
                }
            }],
            "team_b_id" => ["nullable", "numeric", function ($field, $value, $data) {
                if ($value !== null && $value !== "") {
                    $team = Team::find((int)$value);
                    if ($team === null) {
                        return "La squadra selezionata non esiste";
                    }
                }
            }],
            "game_winner_team_id" => ["nullable", "numeric", function ($field, $value, $data) {
                if ($value !== null && $value !== "") {
                    $team = Team::find((int)$value);
                    if ($team === null) {
                        return "La squadra selezionata non esiste";
                    }
                }
            }],
            "id_tournament" => ["nullable", "numeric", function ($field, $value, $data) {
                if ($value !== null && $value !== "") {
                    $tournament = Tournament::find((int)$value);
                    if ($tournament === null) {
                        return "La squadra selezionata non esiste";
                    }
                }
            }],
        ];
    }

    // RELAZIONI CON ALTRE TABELLE------------------------------------
    public function winner()
    {
        return $this->belongsTo(Team::class, "game_winner_team_id");
    }
    public function team_a()
    {
        return $this->belongsTo(Team::class, "team_a_id");
    }
    public function team_b()
    {
        return $this->belongsTo(Team::class, "team_b_id");
    }
    public function tournaments()
    {
        return $this->belongsTo(Tournament::class, "id_tournament");
    }
    public function next_game_id()
    {
        return $this->belongsTo(Game::class, "next_game_id");
    }


    // GESTIONE DELLE LOGICHE-----------------------------

    // Verifico se una partita può essere giocata applicando le regole di dominio:
    // - la partita deve essere nello stato 'scheduled';
    // - entrambe le squadre devono essere assegnate;
    // - le squadre non devono essere soft-deleted;
    // - le squadre devono essere ancora attive nel torneo.

    public function canBePlayed(): bool
    {
        if ($this->game_state !== 'scheduled') {
            return false;
        }

        if ($this->team_a_id === null || $this->team_b_id === null) {
            return false;
        }

        $teamA = Team::find($this->team_a_id);
        $teamB = Team::find($this->team_b_id);

        if ($teamA === null || $teamB === null) {
            return false;
        }

        // soft-delete: squadra inattiva non può giocare
        if ($teamA->deleted_at !== null || $teamB->deleted_at !== null) {
            return false;
        }

        $ttA = TournamentTeam::findByTournamentAndTeam($teamA->id, $this->id_tournament);
        $ttB = TournamentTeam::findByTournamentAndTeam($teamB->id, $this->id_tournament);

        if ($ttA === null || $ttB === null) {
            return false;
        }

        if ($ttA->team_state !== 'in_game' || $ttB->team_state !== 'in_game') {
            return false;
        }

        return true;
    }

    // Assegno il vincitore della partita
    // controllo che la squadra sia A o B, e che la partita sia giocabile

    public function setWinner(Team $team): void
    {
        if (!$this->canBePlayed()) {
            throw new \Exception("La partita non può essere giocata");
        }

        if (!in_array($team->id, [$this->team_a_id, $this->team_b_id])) {
            throw new \Exception("La squadra non fa parte di questa partita");
        }

        $this->game_winner_team_id = $team->id;
    }

    // Determino il perdente confrontando le due squadre assegnate alla partita con la squadra vincente

    public function getLoser(): Team
    {
        if ($this->game_winner_team_id === null) {
            throw new \Exception("Vincitore non ancora assegnato");
        }

        $loserId = $this->game_winner_team_id === $this->team_a_id
            ? $this->team_b_id
            : $this->team_a_id;

        return Team::find($loserId);
    }

    // Gestisco l'avanzamento del vincitore alla partita successiva e allo slot corretto

    public function advanceWinner(): void
    {
        if ($this->next_game_id === null) {
            return;
        }

        $nextGame = Game::find($this->next_game_id);
        if ($nextGame === null) {
            throw new \Exception("Partita successiva non trovata");
        }

        if ($this->next_slot === 'A') {
            $nextGame->team_a_id = $this->game_winner_team_id;
        } else {
            $nextGame->team_b_id = $this->game_winner_team_id;
        }

        $nextGame->update([
            'team_a_id' => $nextGame->team_a_id,
            'team_b_id' => $nextGame->team_b_id
        ]);
    }

    // Gioco la partita applicando tutte le logiche di avanzamento

    public function play(Team $winner): void
    {
        // Verifica che la partita sia giocabile
        if (!$this->canBePlayed()) {
            throw new \Exception("La partita non può essere giocata");
        }

        // Imposto il vincitore
        $this->setWinner($winner);

        // Determino il perdente
        $loser = $this->getLoser();

        // Aggiorno TournamentTeam
        $loserTT = TournamentTeam::findByTournamentAndTeam($loser->id, $this->id_tournament);
        $loserTT->eliminate();

        $winnerTT = TournamentTeam::findByTournamentAndTeam($winner->id, $this->id_tournament);
        $winnerTT->advance();

        // Avanzo il vincitore alla partita successiva
        $this->advanceWinner();

        // Aggiorno lo stato della partita
        $this->update([
            'game_state' => 'played',
            'game_winner_team_id' => $this->game_winner_team_id
        ]);

        // Notifico il torneo che una partita è stata giocata
        $tournament = Tournament::find($this->id_tournament);
        if ($tournament !== null) {
            // se il torneo è finito, chiudi automaticamente
            if ($tournament->isFinished()) {
                $tournament->conclude();
            }
        }
    }
}
