<?php

return ['expiration' => max(1, (int) env('SANCTUM_EXPIRATION_MINUTES', 43200))];
