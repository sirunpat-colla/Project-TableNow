<?php
    $servername = "localhost";
    $Username = "root";
    $Password = "";
    $dbname = "tablenow_db";

    //Create Connection
    $conn = mysqli_connect($servername, $Username, $Password, $dbname);

    //Create Connection
    if(!$conn){
        die("Connection failed" . mysqli_connect_error());        
    }
?>