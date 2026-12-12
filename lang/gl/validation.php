<?php

return [
    'required' => 'O campo :attribute é obrigatorio.',
    'string' => 'O campo :attribute debe ser texto.',
    'email' => 'Introduce un enderezo electrónico válido.',
    'max' => [
        'string' => 'O campo :attribute non pode superar os :max caracteres.',
    ],
    'min' => [
        'numeric' => 'O campo :attribute debe ser como mínimo :min.',
        'string' => 'O campo :attribute debe ter polo menos :min caracteres.',
    ],
    'confirmed' => 'Os contrasinais non coinciden.',
    'boolean' => 'O campo :attribute debe indicar se está activo ou non.',
    'integer' => 'O campo :attribute debe ser un número enteiro.',
    'exists' => 'O valor seleccionado no campo :attribute non existe.',
    'in' => 'O valor seleccionado no campo :attribute non é válido.',
    'unique' => 'Xa existe un rexistro con ese valor no campo :attribute.',
    'date_format' => 'Introduce unha data válida no campo :attribute.',
    'after_or_equal' => 'A data do campo :attribute debe ser igual ou posterior a :date.',
    'array' => 'O campo :attribute debe ser unha lista.',
    'list' => 'O campo :attribute debe ser unha lista.',
    'distinct' => 'Non se pode repetir o mesmo técnico.',

    'custom' => [
        'email' => [
            'unique' => 'Xa hai unha conta con ese enderezo electrónico.',
        ],
        'password' => [
            'regex' => 'O contrasinal non pode superar os 72 bytes (algúns caracteres ocupan máis dun byte) nin conter caracteres nulos.',
        ],
    ],

    'attributes' => [
        'nome' => 'nome',
        'apelidos' => 'apelidos',
        'email' => 'enderezo electrónico',
        'password' => 'contrasinal',
        'codigo' => 'código da aula',
        'localizacion' => 'localización',
        'codigo_inventario' => 'código de inventario',
        'numero_serie' => 'número de serie',
        'id_aula' => 'aula',
        'busca' => 'busca',
        'rol' => 'rol',
        'activo' => 'situación da conta',
        'especialidade' => 'especialidade',
        'titulo' => 'título',
        'descripcion' => 'descrición',
        'id_equipo' => 'equipamento',
        'data_desde' => 'data inicial',
        'data_ata' => 'data final',
        'tecnicos' => 'técnicos',
        'tecnicos.*' => 'técnico',
        'observacion' => 'observación',
    ],
];
