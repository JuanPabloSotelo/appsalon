<?php

return [
    /*
     * Horario de atención del salón (igual todos los días hábiles).
     * Formato 24 horas.
     */
    'hora_apertura' => '08:00',
    'hora_cierre'   => '18:00',

    /*
     * Días cerrados: 0 = domingo ... 6 = sábado.
     * El salón atiende de lunes (1) a sábado (6); cierra los domingos (0).
     */
    'dias_cerrados' => [0],

    /*
     * Intervalo, en minutos, entre horas de inicio disponibles para reservar.
     * Con 30, las horas posibles son 8:00, 8:30, 9:00, etc.
     */
    'intervalo_minutos' => 30,
];