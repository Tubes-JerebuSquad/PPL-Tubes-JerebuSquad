<?php

namespace App\Exceptions;

use RuntimeException;

class HasilInspeksiTerkunciException extends RuntimeException
{
    public function __construct(string $pesan = 'Hasil inspeksi sudah dikirim dan tidak dapat diubah.')
    {
        parent::__construct($pesan);
    }
}
