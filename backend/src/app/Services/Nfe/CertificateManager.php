<?php

namespace App\Services\Nfe;

use App\Models\Empresa;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use NFePHP\Common\Certificate;
use Throwable;

/**
 * Gerencia o certificado digital A1 (.pfx / ICP-Brasil, e-CNPJ) de cada empresa.
 *
 * O arquivo fica em storage/app/certs/empresa-{id}.pfx e a senha é gravada
 * criptografada no banco (cast 'encrypted' no model Empresa). Nada de segredo
 * versionado ou em texto puro no disco de código.
 */
class CertificateManager
{
    /**
     * Valida e armazena um .pfx enviado, preenchendo os metadados na empresa.
     *
     * @throws NfeException
     */
    public function store(Empresa $empresa, UploadedFile $file, string $password): Empresa
    {
        $content = file_get_contents($file->getRealPath());

        // Valida abrindo o certificado (senha correta + arquivo íntegro)
        try {
            $certificate = Certificate::readPfx($content, $password);
        } catch (Throwable $e) {
            throw new NfeException('Certificado inválido ou senha incorreta: '.$e->getMessage(), previous: $e);
        }

        if ($certificate->isExpired()) {
            throw new NfeException('Este certificado está expirado (validade: '.
                $certificate->getValidTo()->format('d/m/Y').').');
        }

        $path = "certs/empresa-{$empresa->id}.pfx";
        Storage::disk('local')->put($path, $content);

        $empresa->update([
            'cert_path' => $path,
            'cert_password' => $password, // cast 'encrypted'
            'cert_titular' => $certificate->getCompanyName(),
            'cert_valid_from' => $certificate->getValidFrom()->format('Y-m-d H:i:s'),
            'cert_valid_to' => $certificate->getValidTo()->format('Y-m-d H:i:s'),
            'cert_uploaded_at' => now(),
        ]);

        return $empresa->refresh();
    }

    /**
     * Carrega o certificado da empresa como objeto do sped-nfe.
     *
     * @throws NfeException
     */
    public function load(Empresa $empresa): Certificate
    {
        if (! $empresa->temCertificado() || ! Storage::disk('local')->exists($empresa->cert_path)) {
            throw new NfeException('Nenhum certificado digital cadastrado para esta empresa. Faça o upload do .pfx primeiro.');
        }

        try {
            return Certificate::readPfx(
                Storage::disk('local')->get($empresa->cert_path),
                (string) $empresa->cert_password,
            );
        } catch (Throwable $e) {
            throw new NfeException('Falha ao ler o certificado da empresa: '.$e->getMessage(), previous: $e);
        }
    }

    /**
     * @return array{cadastrado: bool, valido: bool, expira_em: ?string, titular: ?string}
     */
    public function info(Empresa $empresa): array
    {
        return [
            'cadastrado' => $empresa->temCertificado(),
            'valido' => $empresa->certificado_ok,
            'expira_em' => $empresa->cert_valid_to?->format('Y-m-d H:i:s'),
            'titular' => $empresa->cert_titular,
        ];
    }

    public function delete(Empresa $empresa): void
    {
        if ($empresa->cert_path) {
            Storage::disk('local')->delete($empresa->cert_path);
        }

        $empresa->update([
            'cert_path' => null,
            'cert_password' => null,
            'cert_titular' => null,
            'cert_valid_from' => null,
            'cert_valid_to' => null,
            'cert_uploaded_at' => null,
        ]);
    }
}
