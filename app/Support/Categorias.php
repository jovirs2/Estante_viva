<?php

namespace App\Support;

use App\Models\CosmicAnomaly;
use App\Models\Protagonist;
use App\Models\Setting;
use App\Models\Taboo;

class Categorias
{
    public const MAP = [
        'protagonista' => ['model' => Protagonist::class, 'label' => 'Protagonista', 'plural' => 'Protagonistas', 'fk' => 'protagonist_id', 'dica' => 'Ex.: uma arquivista de um instituto marítimo que…'],
        'cenario' => ['model' => Setting::class, 'label' => 'Cenário', 'plural' => 'Cenários', 'fk' => 'setting_id', 'dica' => 'Comece com preposição. Ex.: em um farol envolto em névoa…'],
        'anomalia' => ['model' => CosmicAnomaly::class, 'label' => 'Anomalia', 'plural' => 'Anomalias', 'fk' => 'cosmic_anomaly_id', 'dica' => 'Ex.: uma estrela que só uma pessoa consegue ver…'],
        'tabu' => ['model' => Taboo::class, 'label' => 'Tabu', 'plural' => 'Tabus', 'fk' => 'taboo_id', 'dica' => 'Complete “sabendo que…”. Ex.: jamais deve pronunciar o nome do que investiga'],
    ];
}
