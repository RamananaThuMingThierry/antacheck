<?php

namespace App\Http\Requests\Web\Concerns;

use Illuminate\Validation\Validator;

trait ValidatesWorkScheduleDays
{
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $weeks = [];
            $seenDays = [];
            $scheduleType = $this->input('type');
            $days = $this->input('days', []);

            if (! is_array($days)) {
                return;
            }

            foreach ($days as $index => $day) {
                if (! is_array($day) || ! isset($day['day_of_week'], $day['week_number'])) {
                    continue;
                }

                $weekNumber = (int) $day['week_number'];
                $key = $weekNumber.'-'.$day['day_of_week'];

                if (isset($seenDays[$key])) {
                    $validator->errors()->add("days.{$index}.day_of_week", 'Cette journée est déjà définie pour cette semaine du cycle.');
                }

                $seenDays[$key] = true;

                if (! filter_var($day['is_working_day'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                    continue;
                }

                $weeks[$weekNumber] = true;
                $minutes = (int) ($day['expected_work_minutes'] ?? 0);

                if ($minutes < 1) {
                    $validator->errors()->add("days.{$index}.expected_work_minutes", 'Les minutes prévues doivent être supérieures à zéro pour un jour travaillé.');
                }

                if ($scheduleType === 'FLEXIBLE') {
                    if (empty($day['flexible_start_from']) || empty($day['flexible_start_until'])) {
                        $validator->errors()->add("days.{$index}.flexible_start_from", 'La plage de début flexible doit être renseignée.');
                    } elseif ($day['flexible_start_from'] > $day['flexible_start_until']) {
                        $validator->errors()->add("days.{$index}.flexible_start_until", 'La fin de la plage flexible doit suivre son début.');
                    }
                } elseif (empty($day['start_time']) || empty($day['end_time'])) {
                    $validator->errors()->add("days.{$index}.start_time", 'Les heures de début et de fin sont obligatoires pour un jour travaillé.');
                } elseif ($day['end_time'] <= $day['start_time'] && ! filter_var($day['ends_next_day'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                    $validator->errors()->add("days.{$index}.ends_next_day", 'Activez la fin le lendemain lorsque l’horaire traverse minuit.');
                }

                foreach (is_array($day['breaks'] ?? null) ? $day['breaks'] : [] as $breakIndex => $break) {
                    if (! is_array($break)) {
                        continue;
                    }

                    if (($break['type'] ?? null) === 'FIXED' && (empty($break['start_time']) || empty($break['end_time']))) {
                        $validator->errors()->add("days.{$index}.breaks.{$breakIndex}.start_time", 'Les heures sont obligatoires pour une pause fixe.');
                    }
                }
            }

            if ($weeks === []) {
                $validator->errors()->add('days', 'Définissez au moins un jour travaillé dans le cycle.');
            }
        });
    }
}
