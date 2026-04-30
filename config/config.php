<?php
$host = "localhost";
$user = "root";
$password = "";
$db = "bralico";

$conn = new mysqli($host,$user,$password,$db);

if ($conn-> connect_errno){
    die("connexion echouée");
}