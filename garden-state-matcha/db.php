<?php
// building database connection to connect to other php files 
// checking database conention link to render
$databaseUrl = getenv('DATABASE_URL');

// splitting connection link to connect render postgresql smoothly with PHP
if ($databaseUrl) {
    $db = parse_url($databaseUrl);
    $host = $db['host'];
    $port = $db['port'] ?? 5432;
    $user = $db['user'];
    $pass = $db['pass'];
    $dbname = ltrim($db['path'], '/');
	} 
else {
    $host = 'dpg-dc337vifngtc73cofbk0-a.ohio-postgres.render.com'; // database server web address
    $port = 5432; // default port num
    $dbname = 'garden_state_matcha'; // database name on render 
    $user = 'garden_state_matcha_user'; // database username
    $pass = 'DB_PASSWORD'; // database password
	}
// concat all details into data source name($dsn) and establish encrypted connection between postgresql and php
$dsn = "pgsql:host=$host;port=$port;dbname=$dbname;sslmode=require;sslcert=none;sslkey=none;sslrootcert=none";

//testing connection
try {
    $pdo = new PDO($dsn, $user, $pass, [ //resusable connection object
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
	} 

// if connection fails 
catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
	}
?>
