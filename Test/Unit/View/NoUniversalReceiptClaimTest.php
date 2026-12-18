<?php

declare(strict_types=1);

namespace Trusteed\AgenticCommerce\Test\Unit\View;

use PHPUnit\Framework\TestCase;

/**
 * El módulo no dice que TODO pedido de agente lleva firma o recibo: solo las compras por el checkout MCP de
 * Trusteed con la protección activada. Fija la intención (sin afirmación universal + condición presente),
 * no el literal, en las plantillas ventas.phtml, seguridad.phtml y dashboard.phtml y en todos los CSV de i18n.
 *
 * NO cubre admin-spa.js ni la SPA del panel (la pantalla «Mis ventas» real la monta la SPA, no ventas.phtml):
 * sus textos viven en el paquete multiplataforma del panel y se corrigen allí, no en este módulo.
 */
final class NoUniversalReceiptClaimTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../..';
    private const TEMPLATES = ['ventas.phtml', 'seguridad.phtml', 'dashboard.phtml'];

    private const UNIVERSAL_EN = '/\b(every|each|all)\b[^.]{0,40}\b(orders?|purchases?|sales?)\b[^.]{0,60}\b(sign(ed|ature)?|receipts?)\b/iu';
    private const UNIVERSAL_ES = '/\b(cada|todos los|todas las)\b[^.]{0,40}\b(pedidos?|compras?|ventas?)\b[^.]{0,60}\b(firma\w*|recibos?|comprobantes?)\b/iu';
    private const MENTIONS_PROOF = '/signed|signature|firma|firmad/iu';
    private const CONDITION = '/MCP|protection|protecci[oó]n|activat|activa/iu';

    /** @return array<string, string> fuente => traducción, de todos los CSV (clave «locale|fuente») */
    private function allCsvRows(): array
    {
        $rows = [];
        foreach (glob(self::ROOT . '/i18n/*.csv') ?: [] as $file) {
            $h = fopen($file, 'r');
            while (($r = fgetcsv($h, 0, ',', '"', '')) !== false) {
                if (count($r) >= 2) {
                    $rows[basename($file) . '|' . $r[0]] = $r[1];
                }
            }
            fclose($h);
        }

        return $rows;
    }

    /** @return list<string> cadenas __('…') de las plantillas, más sus traducciones */
    private function templateTexts(): array
    {
        $csv = $this->allCsvRows();
        $texts = [];
        foreach (self::TEMPLATES as $tpl) {
            preg_match_all("/__\\('((?:[^'\\\\]|\\\\.)*)'/", (string) file_get_contents(self::ROOT . '/view/adminhtml/templates/' . $tpl), $m);
            foreach ($m[1] as $src) {
                $src = str_replace("\\'", "'", $src);
                $texts[] = $src;
                foreach ($csv as $key => $tr) {
                    if (str_ends_with($key, '|' . $src)) {
                        $texts[] = $tr;
                    }
                }
            }
        }

        return array_values(array_unique($texts));
    }

    public function testNoUserFacingStringClaimsEveryOrderIsSignedOrReceipted(): void
    {
        $all = [...array_keys($this->allCsvRows()), ...array_values($this->allCsvRows()), ...$this->templateTexts()];
        $offenders = [];
        foreach ($all as $text) {
            $text = (string) preg_replace('/^[^|]*\|/', '', $text);
            if (preg_match(self::UNIVERSAL_EN, $text) === 1 || preg_match(self::UNIVERSAL_ES, $text) === 1) {
                $offenders[] = $text;
            }
        }
        self::assertSame([], array_values(array_unique($offenders)));
    }

    public function testEveryStringAboutSignaturesOrReceiptsStatesItsCondition(): void
    {
        $texts = $this->templateTexts();
        $about = array_values(array_filter($texts, static fn(string $t): bool => preg_match(self::MENTIONS_PROOF, $t) === 1));
        self::assertGreaterThanOrEqual(8, count($about), 'la prueba debe estar mirando las cadenas de firma/recibo');
        $without = array_values(array_filter($about, static fn(string $t): bool => preg_match(self::CONDITION, $t) !== 1));
        self::assertSame([], $without);
    }
}
