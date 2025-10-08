<?php
//Import PHPMailer classes into the global namespace
//These must be at the top of your script, not inside a function
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

//Load Composer's autoloader (created by composer, not included with PHPMailer)
require 'vendor/autoload.php';

//Create an instance; passing `true` enables exceptions
$mail = new PHPMailer(true);

try {
    //Server settings
    $mail->SMTPDebug = SMTP::DEBUG_SERVER;                      //Enable verbose debug output
    $mail->isSMTP();                                            //Send using SMTP
    $mail->Host       = 'smtp.gmail.com';                     //Set the SMTP server to send through
    $mail->SMTPAuth   = true;                                   //Enable SMTP authentication
    $mail->Username   = 'formateur6c@gmail.com';                     //SMTP username
    $mail->Password   = 'eokj vdts xbmk zhfa';                               //SMTP password
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;            //Enable implicit TLS encryption
    $mail->Port       = 465;    //465 pour du SSL 587 pour du TLS

    //expediteur
    $mail->setFrom('formateur6c@gmail.com', 'Formateur 6C');
    //destinataire
    $mail->addAddress('bassirou6c@gmail.com', 'Bassirou CISSE');     //Add a recipient
    $mail->addAddress('guerrero3103.anthony@gmail.com');
    $mail->addAddress('tristanmeurillon@hotmail.fr'); 
    $mail->addAddress('andrew.bardot@outlook.fr'); 
    $mail->addAddress('barriac.mathieu@gmail.com'); 
    $mail->addAddress('boukhalfa.camil@hotmail.fr'); 
    $mail->addAddress('alouzolo@yahoo.fr'); 
    $mail->addAddress('anaisvirginielebon@gmail.com'); 
    // $mail->addReplyTo('info@example.com', 'Information');
    // $mail->addCC('cc@example.com'); //copie carbonne
    // $mail->addBCC('bcc@example.com'); //copie cachée

    //Attachments
    // $mail->addAttachment('/var/tmp/file.tar.gz');         //Add attachments
    $mail->addAttachment('./docs/img1.jpg', 'imagetest.jpg');    //Optional name

    //Content
    $mail->isHTML(true);                                  //Set email format to HTML
    $mail->Subject = 'TEST PHPMAILER AVEC GMAIL';
    $mail->Body    = '<h1>Je suis le premier mail envoyé depuis GMAIL avec phpMailer.</h1><h2>Le PHP est vraiment très puissant.</h2>';
    $mail->AltBody = '';

    $mail->send();
    echo 'Le message a bien été envoyé';
} catch (Exception $e) {
    echo "Erreur. Mailer Error: {$mail->ErrorInfo}";
}