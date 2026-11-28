<?php

function encrypt($simple_string)
{
    // Storingthe cipher method
    $ciphering = "AES-128-CTR";

    // Using OpenSSl Encryption method
    $iv_length = openssl_cipher_iv_length($ciphering);
    $options   = 0;

    // Non-NULL Initialization Vector for encryption
    $encryption_iv = '1234567891011121';

    // Storing the encryption key
    $encryption_key = "aplcameroon";

    // Using openssl_encrypt() function to encrypt the data
    $encryption = openssl_encrypt($simple_string, $ciphering, $encryption_key, $options, $encryption_iv);
    return $encryption;
}



function decrypt($encryption)
{
    $decryption_iv = '1234567891011121';
    $ciphering = "AES-128-CTR";
    $options   = 0;
    // Storing the decryption key
    $decryption_key = "aplcameroon";

    // Using openssl_decrypt() function to decrypt the data
    $decryption = openssl_decrypt($encryption, $ciphering, $decryption_key, $options, $decryption_iv);

    return $decryption;

}
