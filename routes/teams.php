<?php

// CLIENT HTTP REQUEST -> fetch
// BACKEND -> handles request (builds and sends response)
// CLIENT HTTP handles response -> does something

/* Routes per gestione delle squadre */


use App\Utils\Response;
use App\Models\Team;
use App\Utils\Request;
use Pecee\SimpleRouter\SimpleRouter as Router;

/**
 * GET /api/teams - Lista squadre
 */

Router::get('/teams', function () {
    try {
        $teams = Team::whereNull('deleted_at');
        Response::success($teams)->send();
    } catch (\Exception $e) {
        Response::error(
            'Errore nel recupero della lista squadre: ' . $e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR
        )->send();
    }
});

/* Router::get('/teams', function () {
    try {
        $teams = Team::where('deleted_at', null);
        Response::success($teams)->send();
    } catch (\Exception $e) {
        Response::error('Errore nel recupero della lista squadre: ' . $e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR)->send();
    }
}); */

/**
 * GET /api/teams/{id} - Lista squadre
 */
Router::get('/teams/{id}', function ($id) {
    try {
        $teams = Team::find($id);

        if ($teams === null) {
            Response::error('Squadra non trovata', Response::HTTP_NOT_FOUND)->send();
            return;
        }

        if (!$teams->isActive()) {
            Response::error('Squadra non disponibile', Response::HTTP_NOT_FOUND)->send();
            return;
        }

        Response::success($teams)->send();
    } catch (\Exception $e) {
        Response::error('Errore nel recupero della lista squadre: ' . $e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR)->send();
    }
});


/**
 * POST /api/teams - Crea nuova squadra
 */
Router::post('/teams', function () {
    try {
        $request = new Request();
        $data = $request->json();

        // Validazione

        $errors = Team::validate($data);
        if (!empty($errors)) {
            Response::error('Errore di validazione', Response::HTTP_BAD_REQUEST, $errors)->send();
            return;
        }

        $team = Team::create($data);

        Response::success($team, Response::HTTP_CREATED, "Squadra creata con successo")->send();
    } catch (\Exception $e) {
        Response::error('Errore durante la creazione della nuova squadra: ' . $e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR)->send();
    }
});

Router::match(['put', 'patch'], '/teams/{id}', function ($id) {
    try {
        $request = new Request();
        $data = $request->json();

        $team = Team::find($id);
        if ($team === null) {
            Response::error('Squadra non trovata', Response::HTTP_NOT_FOUND)->send();
            return;
        }

        $errors = Team::validate(array_merge($data, ['id' => $id]));
        if (!empty($errors)) {
            Response::error('Errore di validazione', Response::HTTP_BAD_REQUEST, $errors)->send();
            return;
        }

        if (!$team->isActive()) {
            Response::error('Impossibile modificare una squadra disattivata', Response::HTTP_BAD_REQUEST)->send();
            return;
        }

        $team->update($data);

        Response::success($team, Response::HTTP_OK, "Squadra aggiornata con successo")->send();
    } catch (\Exception $e) {
        Response::error('Errore durante l\'aggiornamento della squadra: ' . $e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR)->send();
    }
});

Router::delete('/teams/{id}', function ($id) {
    try {
        $team = Team::find($id);
        if ($team === null) {
            Response::error('Squadra non trovata', Response::HTTP_NOT_FOUND)->send();
            return;
        }

        $team->softDelete();

        Response::success(null, Response::HTTP_OK, "Squadra eliminata con successo")->send();
    } catch (\Exception $e) {
        Response::error('Errore durante l\'eliminazione della squadra: ' . $e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR)->send();
    }
});
