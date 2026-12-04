<?php

namespace App\Services;

use App\Enums\ProjectPhase;
use App\Models\PhaseDeliverableTemplate;
use App\Models\User;

class PhaseTemplateService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * @return list<array{code: string, name: string, phase: string, pmbok_domains: list<string>, required: bool}>
     */
    public function defaultTemplates(): array
    {
        return [
            [
                'code' => 'INI-ACTA',
                'name' => 'Acta de constitución del proyecto',
                'phase' => ProjectPhase::Inicio->value,
                'pmbok_domains' => ['Interesados', 'Enfoque de desarrollo y ciclo de vida'],
                'required' => true,
            ],
            [
                'code' => 'INI-INTERESADOS',
                'name' => 'Registro de interesados y matriz poder/interés',
                'phase' => ProjectPhase::Inicio->value,
                'pmbok_domains' => ['Interesados'],
                'required' => true,
            ],
            [
                'code' => 'PLA-ENFOQUE',
                'name' => 'Enfoque de desarrollo y alcance (EDT/Backlog)',
                'phase' => ProjectPhase::Planificacion->value,
                'pmbok_domains' => ['Planificación', 'Enfoque de desarrollo y ciclo de vida'],
                'required' => true,
            ],
            [
                'code' => 'PLA-CRONOGRAMA',
                'name' => 'Cronograma con hitos y línea base de presupuesto',
                'phase' => ProjectPhase::Planificacion->value,
                'pmbok_domains' => ['Planificación'],
                'required' => true,
            ],
            [
                'code' => 'PLA-RIESGOS',
                'name' => 'Matriz RACI y registro de riesgos',
                'phase' => ProjectPhase::Planificacion->value,
                'pmbok_domains' => ['Equipo', 'Incertidumbre'],
                'required' => true,
            ],
            [
                'code' => 'EJE-ENTREGABLES',
                'name' => 'Entregables con aceptación del cliente',
                'phase' => ProjectPhase::Ejecucion->value,
                'pmbok_domains' => ['Entrega', 'Trabajo del proyecto'],
                'required' => true,
            ],
            [
                'code' => 'EJE-AVANCE',
                'name' => 'Registro de avance, horas y costos reales',
                'phase' => ProjectPhase::Ejecucion->value,
                'pmbok_domains' => ['Trabajo del proyecto', 'Equipo'],
                'required' => true,
            ],
            [
                'code' => 'SEG-EVM',
                'name' => 'Informe de valor ganado (EVM) frente a líneas base',
                'phase' => ProjectPhase::SeguimientoControl->value,
                'pmbok_domains' => ['Medición'],
                'required' => true,
            ],
            [
                'code' => 'SEG-CAMBIOS',
                'name' => 'Control de cambios y seguimiento de riesgos',
                'phase' => ProjectPhase::SeguimientoControl->value,
                'pmbok_domains' => ['Incertidumbre', 'Medición'],
                'required' => true,
            ],
            [
                'code' => 'CIE-INFORME',
                'name' => 'Informe final de cierre y aceptación formal',
                'phase' => ProjectPhase::Cierre->value,
                'pmbok_domains' => ['Entrega', 'Medición'],
                'required' => true,
            ],
            [
                'code' => 'CIE-LECCIONES',
                'name' => 'Lecciones aprendidas consolidadas',
                'phase' => ProjectPhase::Cierre->value,
                'pmbok_domains' => ['Medición'],
                'required' => true,
            ],
        ];
    }

    /**
     * @return list<array{code: string, name: string, phase: string, pmbok_domains: list<string>, required: bool}>
     */
    public function allTemplates(): array
    {
        $stored = PhaseDeliverableTemplate::query()
            ->orderBy('phase')
            ->orderBy('code')
            ->get();

        if ($stored->isEmpty()) {
            return $this->defaultTemplates();
        }

        $result = [];

        foreach ($stored as $item) {
            /** @var PhaseDeliverableTemplate $item */
            $domains = is_array($item->pmbok_domains)
                ? array_values(array_map(static fn (mixed $d): string => (string) $d, $item->pmbok_domains))
                : [];

            $result[] = [
                'code' => (string) $item->code,
                'name' => (string) $item->name,
                'phase' => (string) $item->phase,
                'pmbok_domains' => $domains,
                'required' => (bool) $item->required,
            ];
        }

        return $result;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function buildInitialDeliverables(): array
    {
        return array_map(
            static fn (array $tpl): array => [
                'code' => $tpl['code'],
                'name' => $tpl['name'],
                'phase' => $tpl['phase'],
                'pmbok_domains' => $tpl['pmbok_domains'],
                'required' => $tpl['required'],
                'completed' => false,
                'completed_at' => null,
                'completed_by' => null,
            ],
            $this->allTemplates(),
        );
    }

    /**
     * @param  array{code: string, name: string, phase: string, pmbok_domains: list<string>, required: bool}  $data
     */
    public function createTemplate(array $data, User $actor, ?string $ipAddress = null): PhaseDeliverableTemplate
    {
        /** @var PhaseDeliverableTemplate $template */
        $template = PhaseDeliverableTemplate::query()->create([
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'phase' => $data['phase'],
            'pmbok_domains' => $data['pmbok_domains'],
            'required' => $data['required'],
        ]);

        $this->auditLogService->record(
            action: 'phase_template.created',
            entityType: 'PhaseDeliverableTemplate',
            entityId: (string) $template->getKey(),
            actor: $actor,
            oldValues: null,
            newValues: [
                'code' => $template->code,
                'name' => $template->name,
                'phase' => $template->phase,
                'required' => $template->required,
            ],
            ipAddress: $ipAddress,
        );

        return $template;
    }

    public function deleteTemplate(PhaseDeliverableTemplate $template, User $actor, ?string $ipAddress = null): void
    {
        $oldValues = [
            'code' => $template->code,
            'name' => $template->name,
            'phase' => $template->phase,
            'required' => $template->required,
        ];
        $entityId = (string) $template->getKey();

        $template->delete();

        $this->auditLogService->record(
            action: 'phase_template.deleted',
            entityType: 'PhaseDeliverableTemplate',
            entityId: $entityId,
            actor: $actor,
            oldValues: $oldValues,
            newValues: null,
            ipAddress: $ipAddress,
        );
    }
}
