<?php

require __DIR__ . '/../includes/functions.php';

var_dump(isValidEmail("test@gmail.com"));
var_dump(isValidEmail("hello123"));

echo escape("<h1>Hello</h1>");