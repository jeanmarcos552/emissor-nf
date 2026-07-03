<?php

namespace App\Services\Nfe;

use RuntimeException;

/**
 * Erro de domínio da emissão de NF-e. O handler da API traduz para HTTP 422/500
 * com mensagem legível, sem vazar stack trace do sped-nfe.
 */
class NfeException extends RuntimeException
{
}
