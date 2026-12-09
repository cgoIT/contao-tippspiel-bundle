<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\Tests\Squad;

use Cgoit\TippspielBundle\Squad\WikipediaSquadParser;
use PHPUnit\Framework\TestCase;

final class WikipediaSquadParserTest extends TestCase
{
    private const string WIKITEXT = <<<'WIKI'
        == Kader ==

        === FC Bayern München ===
        '''Kapitän:''' [[Manuel Neuer]]
        {| class="wikitable"
        |-
        ! Nr.
        |-
        | {{0}}1 || || style="text-align:left" {{PersonZelle|Manuel|Neuer}} || data-sort-value="1"| Tor || {{Alter|1986|3|27|2026|8|28}} || ||
        |-
        | {{0}}3 || {{KOR|#}} || style="text-align:left" {{PersonZelle|Min-jae|Kim|Kim Min-jae (Fußballspieler)}} || data-sort-value="2"| Abwehr || {{Alter|1996|11|15|2026|8|28}} || ||
        |-
        | 11 || || style="text-align:left" {{PersonZelle|Nathaniel|Brown|k=Fußballspieler}} || data-sort-value="2"| Abwehr || {{Alter|2003|6|16|2026|8|28}} || ||
        |-
        | 40 || {{BRA|#}} ||style="text-align:left"| [[Rômulo Cardoso|Rômulo]]<sup>1</sup> ||data-sort-value="4"| Sturm || {{Alter|2002|2|8|2026|8|29}} || ||
        |-
        |[[Datei:Trainer Foto.png|280px]]
        {{Alter|1980|12|20|2026|8|28}} || Sturm || ||
        |-
        | 99 || || style="text-align:left" {{PersonZelle||Raphinha}} || data-sort-value="4"| Sturm || || ||
        |}

        === Siehe auch ===
        Keine Tabelle.
        WIKI;

    public function testParsesClubsPlayersBirthdatesNumbersAndPositions(): void
    {
        $squads = new WikipediaSquadParser()->parse(self::WIKITEXT);

        $this->assertSame(['FC Bayern München'], array_keys($squads));
        $this->assertSame(['Manuel Neuer', 'Min-jae Kim', 'Nathaniel Brown', 'Rômulo', 'Raphinha'], array_map(static fn ($p): string => $p->name(), $squads['FC Bayern München']));

        [$neuer, $kim, , $romulo, $raphinha] = $squads['FC Bayern München'];
        $this->assertSame(['2002-02-08', 40, 'Sturm', ''], [$romulo->birthdate, $romulo->number, $romulo->position, $romulo->firstname]);
        $this->assertSame(['1986-03-27', 1, 'Tor'], [$neuer->birthdate, $neuer->number, $neuer->position]);
        $this->assertSame(['1996-11-15', 3, 'Abwehr'], [$kim->birthdate, $kim->number, $kim->position]);
        $this->assertSame(['', 'Raphinha', 99, 'Sturm'], [$raphinha->birthdate, $raphinha->lastname, $raphinha->number, $raphinha->position]);
    }
}
