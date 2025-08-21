<?php
// konfigurasi db
 $hostname = 'localhost';
 $username = 'root';
 $password = '';

 $database = 'rai';

//  koneksi database

 $conn = new mysqli($hostname, $username, $password, $database);
 
 if ($conn->connect_error) {
   die("koneksi gagal: ". $conn->connect_error);
 }

 ?>