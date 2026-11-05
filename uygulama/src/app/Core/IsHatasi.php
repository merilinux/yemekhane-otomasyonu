<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Kullanıcıya olduğu gibi gösterilebilecek iş kuralı hatası.
 * Örn. stored procedure'ün döndürdüğü "Bakiye yetersiz." ya da
 * uygulamanın "Bu menüyü zaten değerlendirdiniz." mesajı.
 */
final class IsHatasi extends RuntimeException
{
}
