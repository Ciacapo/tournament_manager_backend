<?php

namespace App\Models;

use App\Traits\WithValidate;
use App\Models\Tournament;

class Team extends BaseModel
{

    use WithValidate;

    public ?string $team_name = null;
    public ?string $deleted_at = null;

    /**
     * Nome della collection
     */
    protected static ?string $table = "teams";

    public function __construct(array $data = [])
    {
        parent::__construct($data);
    }

    protected static function validationRules(): array
    {
        return [
            "team_name" => ["required", "min:1", "max:50"],
        ];
    }

    // RELAZIONI CON ALTRE TABELLE
    public function tournaments()
    {
        return $this->hasMany(Tournament::class);
    }

    // GESTIONE DELLE LOGICHE-----------------------------
    
    // Verifico se la squadra è attiva nell'applicativo tramite controllo su deleted_at
    public function isActive(): bool
    {
        return $this->deleted_at === null;
    }

    // Disattivo la squadra senza eliminarla fisicamente quindi preservando i dati storici
    public function softDelete(): void
    {
        if ($this->deleted_at !== null) {
            throw new \Exception("La squadra è già disattivata");
        }

        $this->deleted_at = date('Y-m-d H:i:s');
        $this->update([
            'deleted_at' => $this->deleted_at
        ]);
    }


}
