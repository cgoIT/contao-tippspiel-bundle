<?php

declare(strict_types=1);

/*
 * This file is part of cgoit\contao-tippspiel-bundle for Contao Open Source CMS.
 *
 * @copyright  Copyright (c) cgoIT
 * @author     cgoIT <https://cgo-it.de>
 * @license    LGPL-3.0-or-later
 */

namespace Cgoit\TippspielBundle\EventListener;

use Cgoit\TippspielBundle\Fixture\ResultLabel;
use Contao\BackendUser;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Manuelle Ergebniskorrektur (9.1): Ändert ein Admin Ergebnis oder Status eines Spiels aus der Datenquelle,
 * wird das als Korrektur gekennzeichnet (mit Grund, Zeitpunkt, Benutzer, Vorwert) und der Abgleich überschreibt es nicht mehr.
 * Entfernt der Admin den Haken „Manuell korrigiert", gilt beim nächsten Abgleich wieder die Datenquelle.
 */
class FixtureCorrectionListener
{
    private const array RESULT_FIELDS = ['halftimeHome', 'halftimeAway', 'finalHome', 'finalAway', 'status'];

    public function __construct(
        private readonly Security $security,
        private readonly ClockInterface $clock,
        private readonly TranslatorInterface $translator,
    ) {
    }

    /**
     * @param array<string, mixed> $values
     *
     * @return array<string, mixed>
     */
    #[AsCallback('tl_tippspiel_fixture', 'config.onbeforesubmit')]
    public function onBeforeSubmit(array $values, DataContainer $dc): array
    {
        $current = $dc->getCurrentRecord();
        $user = $this->security->getUser();

        return $this->apply($values, \is_array($current) ? $current : [], $user instanceof BackendUser ? $user->username : '', $user instanceof BackendUser && $user->isAdmin);
    }

    /**
     * @param array<string, mixed> $values
     * @param array<string, mixed> $current
     *
     * @return array<string, mixed>
     */
    public function apply(array $values, array $current, string $username, bool $isAdmin): array
    {
        if ('' === (string) ($current['externalId'] ?? '')) {
            return $values;
        }

        if (!empty($current['manual']) && \array_key_exists('manual', $values) && !$values['manual']) {
            // Korrektur aufheben: Vermerk löschen, die Datenquelle gilt beim nächsten Abgleich wieder
            return $values + ['manualAt' => 0, 'manualBy' => '', 'manualReason' => '', 'manualPrevious' => '', 'sourceResult' => ''];
        }

        $changed = array_filter(self::RESULT_FIELDS, static fn (string $f): bool => \array_key_exists($f, $values) && (string) $values[$f] !== (string) ($current[$f] ?? ''));

        if ([] === $changed) {
            return $values;
        }

        if (!$isAdmin) {
            throw new \InvalidArgumentException($this->translator->trans('ERR.tippspielCorrectionAdminOnly', [], 'contao_default'));
        }

        if ('' === trim((string) ($values['manualReason'] ?? $current['manualReason'] ?? ''))) {
            throw new \InvalidArgumentException($this->translator->trans('ERR.tippspielCorrectionReason', [], 'contao_default'));
        }

        // Vorwert nur beim ersten Eingriff festhalten, später bleibt der ursprüngliche Stand sichtbar
        return [
            'manual' => 1,
            'manualAt' => $this->clock->now()->getTimestamp(),
            'manualBy' => $username,
            'manualPrevious' => !empty($current['manual']) ? (string) $current['manualPrevious'] : ResultLabel::ofRow($current),
        ] + $values;
    }
}
