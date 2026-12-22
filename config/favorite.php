<?php

return [
    // Let guests favorite models: their favorites are kept by session id, and
    // convertSessionToUserFavorites() gives them to the user after login.
    'sessions' => false,
];
