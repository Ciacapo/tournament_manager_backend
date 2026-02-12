<?php

// CLIENT HTTP REQUEST -> fetch
// BACKEND -> handles request (builds and sends response)
// CLIENT HTTP handles response -> does something

/* Routes per gestione dei tornei */


use App\Utils\Response;
use App\Models\Tournament;
use App\Models\Game;
use App\Utils\Request;
use Pecee\SimpleRouter\SimpleRouter as Router;

/**
 * GET /api/tournaments - Lista tornei
 */
Router::get('/tournaments', function () {
    try {
        $tournaments = Tournament::all();
        Response::success($tournaments)->send();
    } catch (\Exception $e) {
        Response::error('Errore nel recupero della lista tornei: ' . $e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR)->send();
    }
});

/**
 * GET /api/tournaments/{id} - Lista tornei (id)
 */
Router::get('/tournaments/{id}', function ($id) {
    try {
        $tournaments = Tournament::find($id);

        if ($tournaments === null) {
            Response::error('Torneo non trovato', Response::HTTP_NOT_FOUND)->send();
            return;
        }

        Response::success($tournaments)->send();
    } catch (\Exception $e) {
        Response::error('Errore nel recupero della lista tornei: ' . $e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR)->send();
    }
});

/**
 * GET /api/tournaments/{id}/bracket
 */
Router::get('/tournaments/{id}/bracket', function ($id) {
    try {
        $tournament = Tournament::find($id);

        if ($tournament === null) {
            Response::error('Torneo non trovato', Response::HTTP_NOT_FOUND)->send();
            return;
        }

        // where() ritorna un ARRAY
        $games = Game::where('id_tournament', $id);

        $bracket = [
            'round_1' => [],
            'round_2' => [],
            'round_3' => null,
        ];

        foreach ($games as $game) {
            switch ($game->round) {
                case '1':
                    $bracket['round_1'][] = $game;
                    break;
                case '2':
                    $bracket['round_2'][] = $game;
                    break;
                case '3':
                    $bracket['round_3'] = $game;
                    break;
            }
        }

        Response::success($bracket)->send();
    } catch (\Exception $e) {
        Response::error(
            'Errore nel recupero del bracket: ' . $e->getMessage(),
            Response::HTTP_INTERNAL_SERVER_ERROR
        )->send();
    }
});


/**
 * POST /api/tournaments - Crea nuovo torneo
 */
Router::post('/tournaments', function () {
    try {
        $request = new Request();
        $data = $request->json();

        // Validazione

        $errors = Tournament::validate($data);
        if (!empty($errors)) {
            Response::error('Errore di validazione', Response::HTTP_BAD_REQUEST, $errors)->send();
            return;
        }

        $tournament = Tournament::create($data);

        Response::success($tournament, Response::HTTP_CREATED, "Torneo creato con successo")->send();
    } catch (\Exception $e) {
        Response::error('Errore durante la creazione del nuovo torneo: ' . $e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR)->send();
    }
});


// Per startare un torneo
Router::post('/tournaments/{id}/start', function ($id) {
    try {
        $tournament = Tournament::find($id);
        if ($tournament === null) {
            Response::error('Torneo non trovato', 404)->send();
            return;
        }

        $tournament->start();

        Response::success($tournament, 200, 'Torneo avviato')->send();
    } catch (\Exception $e) {
        Response::error($e->getMessage(), 400)->send();
    }
});


// POST /api/tournaments/- Genero bracket del torneo

/* Router::post('/tournaments', function () {
    try {
       $request = new Request();
       $data = $request->json();
       $errors = Tournament::validate($data);
       if(!empty($errors)) {
        Response::error('Errore di validazione', Response::HTTP_BAD_REQUEST, $errors)->send();
        return;
       }
        // Generazione bracket
        $tournament = $this->generateBracket();

        Response::success($tournament, Response::HTTP_CREATED, 'Bracket generato con successo')->send();

    } catch (\Exception $e) {
        Response::error($e->getMessage(), Response::HTTP_BAD_REQUEST)->send();
    }
}); */

//VERSIONE VECCHIA
Router::post('/tournaments/{id}/bracket', function ($id) {
    try {
        $tournament = Tournament::find($id);
        if ($tournament === null) {
            Response::error('Torneo non trovato', Response::HTTP_NOT_FOUND)->send();
            return;
        }

        // Generazione bracket
        $tournament->generateBracket();

        Response::success($tournament, Response::HTTP_CREATED, 'Bracket generato con successo')->send();
    } catch (\Exception $e) {
        Response::error($e->getMessage(), Response::HTTP_BAD_REQUEST)->send();
    }
});

Router::match(['put', 'patch'], '/tournaments/{id}', function ($id) {
    try {
        $request = new Request();
        $data = $request->json();

        $tournament = Tournament::find($id);
        if ($tournament === null) {
            Response::error('Torneo non trovato', Response::HTTP_NOT_FOUND)->send();
            return;
        }

        $errors = Tournament::validate(array_merge($data, ['id' => $id]));
        if (!empty($errors)) {
            Response::error('Errore di validazione', Response::HTTP_BAD_REQUEST, $errors)->send();
            return;
        }

        $tournament->update($data);

        Response::success($tournament, Response::HTTP_OK, "Torneo aggiornato con successo")->send();
    } catch (\Exception $e) {
        Response::error('Errore durante l\'aggiornamento del torneo: ' . $e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR)->send();
    }
});

Router::match(['put', 'patch'], '/tournaments/{id}', function ($id) {
    try {
        $request = new Request();
        $data = $request->json();

        $tournament = Tournament::find($id);
        if ($tournament === null) {
            Response::error('Torneo non trovato', Response::HTTP_NOT_FOUND)->send();
            return;
        }

        $errors = Tournament::validate(array_merge($data, ['id' => $id]));
        if (!empty($errors)) {
            Response::error('Errore di validazione', Response::HTTP_BAD_REQUEST, $errors)->send();
            return;
        }

        $tournament->update($data);

        Response::success($tournament, Response::HTTP_OK, "Torneo aggiornato con successo")->send();
    } catch (\Exception $e) {
        Response::error('Errore durante l\'aggiornamento del torneo: ' . $e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR)->send();
    }
});

Router::delete('/tournaments/{id}', function ($id) {
    try {
        $tournament = Tournament::find($id);
        if ($tournament === null) {
            Response::error('Torneo non trovato', Response::HTTP_NOT_FOUND)->send();
            return;
        }

        $tournament->delete();

        Response::success(null, Response::HTTP_OK, "Torneo eliminato con successo")->send();
    } catch (\Exception $e) {
        Response::error('Errore durante l\'eliminazione del torneo: ' . $e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR)->send();
    }
});
