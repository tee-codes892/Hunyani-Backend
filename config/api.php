<?php

return [

    'document_max_kb' => (int) env('DOCUMENT_MAX_KB', 10240),

    'default_per_page' => (int) env('API_DEFAULT_PER_PAGE', 15),

    'max_per_page' => (int) env('API_MAX_PER_PAGE', 100),

];
