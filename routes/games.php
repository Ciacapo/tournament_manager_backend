<?php

// CLIENT HTTP REQUEST -> fetch
// BACKEND -> handles request (builds and sends response)
// CLIENT HTTP handles response -> does something

/* Routes per gestione dei partite */


use App\Utils\Response;
use App\Models\Game;
use App\Models\Team;
use App\Utils\Request;
use Pecee\SimpleRouter\SimpleRouter as Router;

/**
 * GET /api/games - Lista partite
 */
Router::get('/games', function () {
    try {
        $games = Game::all();
        Response::success($games)->send();
    } catch (\Exception $e) {
        Response::error('Errore nel recupero della lista partite: ' . $e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR)->send();
    }
});

/**
 * GET /api/games/{id} - Lista partite (id)
 */
Router::get('/games/{id}', function ($id) {
    try {
        $games = Game::find($id);

        if($games === null) {
            Response::error('Partita non trovata', Response::HTTP_NOT_FOUND)->send();
            return;
        }

        Response::success($games)->send();
    } catch (\Exception $e) {
        Response::error('Errore nel recupero della lista partite: ' . $e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR)->send();
    }
});


/**
 * POST /api/games - Crea nuova partita
 */
Router::post('/games', function () {
    try {
        $request = new Request();
        $data = $request->json();

        // Validazione

        $errors = Game::validate($data);
        if (!empty($errors)) {
            Response::error('Errore di validazione', Response::HTTP_BAD_REQUEST, $errors)->send();
            return;
        }

        $game = Game::create($data);

        Response::success($game, Response::HTTP_CREATED, "Partita creata con successo")->send();
    } catch (\Exception $e) {
        Response::error('Errore durante la creazione della nuova partita: ' . $e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR)->send();
    }
});

// Per giocare una partita

Router::post('/games/{id}/play', function ($id) {
    try {
        $request = new Request();
        $data = $request->json();

        $game = Game::find($id);
        if ($game === null) {
            Response::error('Partita non trovata', 404)->send();
            return;
        }

        $winner = Team::find($data['winner_team_id'] ?? null);
        if ($winner === null) {
            Response::error('Squadra vincitrice non valida', 400)->send();
            return;
        }

        $game->play($winner);

        Response::success($game, 200, 'Partita giocata con successo')->send();
    } catch (\Exception $e) {
        Response::error($e->getMessage(), 400)->send();
    }
});

Router::match(['put', 'patch'], '/games/{id}', function($id) {
    try {
        $request = new Request();
        $data = $request->json();

        $game = Game::find($id);
        if($game === null) {
            Response::error('Partita non trovata', Response::HTTP_NOT_FOUND)->send();
            return;
        }

        $errors = Game::validate(array_merge($data, ['id' => $id]));
        if (!empty($errors)) {
            Response::error('Errore di validazione', Response::HTTP_BAD_REQUEST, $errors)->send();
            return;
        }

        $game->update($data);

        Response::success($game, Response::HTTP_OK, "Partita aggiornata con successo")->send();
    } catch (\Exception $e) {
        Response::error('Errore durante l\'aggiornamento della partita: ' . $e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR)->send();
    }
});

Router::delete('/games/{id}', function($id) {
    try {
        $game = Game::find($id);
        if($game === null) {
            Response::error('Partita non trovata', Response::HTTP_NOT_FOUND)->send();
            return;
        }

        $game->delete();

        Response::success(null, Response::HTTP_OK, "Partita eliminata con successo")->send();
    } catch (\Exception $e) {
        Response::error('Errore durante l\'eliminazione della partita: ' . $e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR)->send();
    }
});