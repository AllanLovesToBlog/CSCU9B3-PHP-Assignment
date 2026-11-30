<?php
// A quick message makes it clear when this example starts running.
print("Connecting...<br>");

// Keep the connection details together so they are easy to update.
function connect()
{
	$host = 'mysql-uks-uos-csm-prd-mysql01-01.mysql.database.azure.com';

	// Replace these example values with your own database login.
	$dbname = 'yourusername';
	$user = 'yourusername';
	$pass = 'yourpassword';
	
	// This sample connects over SSL, as required by the hosted database.
	$db = mysqli_init();
	mysqli_ssl_set($db, NULL, NULL, "/var/www/html/BaltimoreCyberTrustRoot.crt.pem", NULL, NULL);
     	$db->real_connect($host, $user, $pass, $dbname, 3306, MYSQLI_CLIENT_SSL, MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT);
	if (!$db)
	{
 	print("Connection failed");
 	return 0;
	}
	return $db;
}

// Try the connection and show whether it worked.
$db = connect();
if ($db==0)
	print("Failed to connect");
else
	print("Connected!");



?>