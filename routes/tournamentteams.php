<?php

// CLIENT HTTP REQUEST -> fetch
// BACKEND -> handles request (builds and sends response)
// CLIENT HTTP handles response -> does something

/* Routes per gestione dei tornei */


use App\Utils\Response;
use App\Models\TournamentTeam;
use App\Utils\Request;
use App\Database\DB;
use Pecee\SimpleRouter\SimpleRouter as Router;

/**
 * GET /api/tournaments/{tournament_id}/teams - Lista squadre nel torneo
 */
Router::get('/tournaments/{tournament_id}/teams', function ($tournament_id) {
    try {
        // Recupera tutte le iscrizioni della squadra per il torneo specificato
        $tournament_teams = TournamentTeam::where('tournament_id', $tournament_id);

        // Restituisce i dati con successo
        Response::success($tournament_teams)->send();
    } catch (\Exception $e) {
        // Gestione errori in caso di problemi con il database
        Response::error(
            'Errore nel recupero della lista squadre nel torneo: ' . $e->getMessage(),
            Response::HTTP_INTERNAL_SERVER_ERROR
        )->send();
    }
});

/**
 * POST /api/tournaments{tournament_id} - Iscrivere una squadra a un torneo
 */
Router::post('/tournaments/teams', function () {
    try {
        $request = new Request();
        $data = $request->json();

        // Validazione
        $errors = TournamentTeam::validate($data);
        if (!empty($errors)) {
            Response::error('Errore di validazione', Response::HTTP_BAD_REQUEST, $errors)->send();
            return;
        }

        // Recupera il numero di squadre già iscritte al torneo
        $existingTeams = TournamentTeam::where('tournament_id', $data['tournament_id']);
        if (count($existingTeams) >= 8) {
            Response::error('Non puoi iscrivere più di 8 squadre a questo torneo', Response::HTTP_BAD_REQUEST)->send();
            return;
        }

        $tournamentTeam = TournamentTeam::create($data);

        Response::success($tournamentTeam, Response::HTTP_CREATED, "Squadra iscritta con successo")->send();
    } catch (\Exception $e) {
        Response::error('Errore durante l\'inserimento della squadra al torneo: ' . $e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR)->send();
    }
});

Router::match(['put', 'patch'], '/tournaments/{tournament_id}/teams/{team_id}', function ($tournament_id, $team_id) {
    try {
        $request = new Request();
        $data = $request->json();

        $tournament_team = TournamentTeam::findByTournamentAndTeam($team_id, $tournament_id);
        if ($tournament_team === null) {
            Response::error('Iscrizione squadra non trovata', Response::HTTP_NOT_FOUND)->send();
            return;
        }
        $errors = TournamentTeam::validate(array_merge($tournament_team->toArray(), $data));
        if (!empty($errors)) {
            Response::error('Errore di validazione', Response::HTTP_BAD_REQUEST, $errors)->send();
            return;
        }

        // non faccio update perchè il BaseModel non mi dà modo di gestire una pk composta; custom save che gestisce insert o update in base alla coppia di team_id e tournament_id
        $tournament_team->fill($data);
        $tournament_team->save();

        Response::success($tournament_team, Response::HTTP_OK, "Iscrizione aggiornata con successo")->send();
    } catch (\Exception $e) {
        Response::error('Errore durante l\'aggiornamento dell\'iscrizione: ' . $e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR)->send();
    }
});

Router::delete('/tournaments/{tournament_id}/teams/{team_id}', function ($tournament_id, $team_id) {
    try {
        $tournament_team = TournamentTeam::findByTournamentAndTeam($team_id, $tournament_id);
        if ($tournament_team === null) {
            Response::error('Iscrizione squadra non trovata', Response::HTTP_NOT_FOUND)->send();
            return;
        }

        $tournament_team->delete();

        Response::success(null, Response::HTTP_OK, "Iscrizione rimossa con successo")->send();
    } catch (\Exception $e) {
        Response::error('Errore durante la rimozione dell\'iscrizione dal torneo: ' . $e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR)->send();
    }
});
