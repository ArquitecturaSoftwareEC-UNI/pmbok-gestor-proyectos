<?php

namespace Database\Seeders;

use App\Enums\CharterStatus;
use App\Enums\DevelopmentApproach;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\StakeholderLevel;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\Stakeholder;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\PhaseTemplateService;
use Illuminate\Database\Seeder;

class DemoPortfolioSeeder extends Seeder
{
    public function run(): void
    {
        /** @var User $pmo */
        $pmo = User::query()->updateOrCreate(
            ['email' => 'pmo@pmbok.local'],
            [
                'name' => 'Líder de la PMO',
                'password' => 'PmoAdmin123!',
                'role' => UserRole::Superadmin->value,
                'is_active' => true,
            ],
        );

        /** @var User $managerAna */
        $managerAna = User::query()->updateOrCreate(
            ['email' => 'gerente@pmbok.local'],
            [
                'name' => 'Ana Torres (Gerente Senior)',
                'password' => 'Gerente123!',
                'role' => UserRole::Administrador->value,
                'is_active' => true,
            ],
        );

        /** @var User $managerCarlos */
        $managerCarlos = User::query()->updateOrCreate(
            ['email' => 'carlos.mendez@pmbok.local'],
            [
                'name' => 'Carlos Méndez (Gerente Ágil)',
                'password' => 'Gerente123!',
                'role' => UserRole::Administrador->value,
                'is_active' => true,
            ],
        );

        /** @var User $managerElena */
        $managerElena = User::query()->updateOrCreate(
            ['email' => 'elena.rojas@pmbok.local'],
            [
                'name' => 'Elena Rojas (Gerente Infraestructura)',
                'password' => 'Gerente123!',
                'role' => UserRole::Administrador->value,
                'is_active' => true,
            ],
        );

        $templateService = new PhaseTemplateService(new AuditLogService);
        $baseDeliverables = $templateService->buildInitialDeliverables();

        $projectsSpec = [
            [
                'code' => 'PRJ-DEMO-01',
                'name' => 'Portal Académico Omnicanal',
                'description' => 'Renovación accesible del portal estudiantil con enfoque adaptativo PMBOK 7.',
                'sponsor' => 'Vicerrectorado Académico',
                'manager' => $managerAna,
                'phase' => ProjectPhase::Inicio,
                'days_ago' => 3,
                'status' => ProjectStatus::Activo,
                'budget' => 65000.0,
                'start_date' => now()->subDays(10)->toDateString(),
                'end_date' => now()->addMonths(5)->toDateString(),
                'completed_phases' => [],
                'complete_current' => false,
                'approach' => DevelopmentApproach::Adaptativo,
                'charter_status' => CharterStatus::Borrador,
            ],
            [
                'code' => 'PRJ-DEMO-02',
                'name' => 'Motor de Pagos Institucional',
                'description' => 'Integración de pasarela financiera y conciliación automática para matrículas.',
                'sponsor' => 'Dirección Financiera',
                'manager' => $managerAna,
                'phase' => ProjectPhase::Planificacion,
                'days_ago' => 19,
                'status' => ProjectStatus::Pausado,
                'budget' => 95000.0,
                'start_date' => now()->subMonths(2)->toDateString(),
                'end_date' => now()->addMonths(4)->toDateString(),
                'completed_phases' => [ProjectPhase::Inicio->value],
                'complete_current' => false,
                'approach' => DevelopmentApproach::Predictivo,
                'charter_status' => CharterStatus::Aprobada,
            ],
            [
                'code' => 'PRJ-DEMO-03',
                'name' => 'Plataforma de Analítica Curricular',
                'description' => 'Tableros predictivos de retención estudiantil y alertas tempranas.',
                'sponsor' => 'Dirección de Calidad',
                'manager' => $managerCarlos,
                'phase' => ProjectPhase::Ejecucion,
                'days_ago' => 36,
                'status' => ProjectStatus::Activo,
                'budget' => 110000.0,
                'start_date' => now()->subMonths(6)->toDateString(),
                'end_date' => now()->subDays(5)->toDateString(),
                'completed_phases' => [ProjectPhase::Inicio->value, ProjectPhase::Planificacion->value],
                'complete_current' => false,
                'approach' => DevelopmentApproach::Hibrido,
                'charter_status' => CharterStatus::Aprobada,
            ],
            [
                'code' => 'PRJ-DEMO-04',
                'name' => 'App Móvil de Servicios Estudiantiles',
                'description' => 'Aplicación multiplataforma de trámites, biblioteca y notificaciones.',
                'sponsor' => 'Secretaría General',
                'manager' => $managerCarlos,
                'phase' => ProjectPhase::SeguimientoControl,
                'days_ago' => 6,
                'status' => ProjectStatus::Activo,
                'budget' => 82000.0,
                'start_date' => now()->subMonths(4)->toDateString(),
                'end_date' => now()->addMonths(2)->toDateString(),
                'completed_phases' => [
                    ProjectPhase::Inicio->value,
                    ProjectPhase::Planificacion->value,
                    ProjectPhase::Ejecucion->value,
                ],
                'complete_current' => true,
                'approach' => DevelopmentApproach::Adaptativo,
                'charter_status' => CharterStatus::Aprobada,
            ],
            [
                'code' => 'PRJ-DEMO-05',
                'name' => 'Migración de Identidad Digital SSO',
                'description' => 'Unificación de autenticación institucional bajo estándares federados.',
                'sponsor' => 'Dirección de TI',
                'manager' => $managerElena,
                'phase' => ProjectPhase::Cierre,
                'days_ago' => 12,
                'status' => ProjectStatus::Cerrado,
                'budget' => 54000.0,
                'start_date' => now()->subMonths(7)->toDateString(),
                'end_date' => now()->subDays(15)->toDateString(),
                'completed_phases' => ProjectPhase::values(),
                'complete_current' => true,
                'approach' => DevelopmentApproach::Predictivo,
                'charter_status' => CharterStatus::Aprobada,
            ],
        ];

        foreach ($projectsSpec as $spec) {
            /** @var User $mgr */
            $mgr = $spec['manager'];
            /** @var ProjectPhase $phaseEnum */
            $phaseEnum = $spec['phase'];
            /** @var ProjectStatus $statusEnum */
            $statusEnum = $spec['status'];

            $deliverables = [];
            foreach ($baseDeliverables as $tpl) {
                $done = in_array($tpl['phase'], $spec['completed_phases'], true)
                    || ($spec['complete_current'] && $tpl['phase'] === $phaseEnum->value);

                $tpl['completed'] = $done;
                $tpl['completed_at'] = $done ? now()->subDays(8)->toIso8601String() : null;
                $tpl['completed_by'] = $done ? $mgr->name : null;
                $deliverables[] = $tpl;
            }

            $approvals = $this->buildApprovalsUpTo($phaseEnum, $pmo);

            /** @var Project $project */
            $project = Project::query()->updateOrCreate(
                ['code' => $spec['code']],
                [
                    'name' => $spec['name'],
                    'description' => $spec['description'],
                    'sponsor' => $spec['sponsor'],
                    'manager_id' => (string) $mgr->getKey(),
                    'manager_name' => $mgr->name,
                    'current_phase' => $phaseEnum->value,
                    'phase_started_at' => now()->subDays($spec['days_ago']),
                    'status' => $statusEnum->value,
                    'preliminary_budget' => $spec['budget'],
                    'start_date' => $spec['start_date'],
                    'end_date' => $spec['end_date'],
                    'deliverables' => $deliverables,
                    'phase_approvals' => $approvals,
                ],
            );

            $projectId = (string) $project->getKey();
            $isApproved = $spec['charter_status'] === CharterStatus::Aprobada;

            ProjectCharter::query()->updateOrCreate(
                ['project_id' => $projectId],
                [
                    'justification' => 'Alinear capacidades digitales con los objetivos estratégicos institucionales.',
                    'objectives' => 'Cumplir alcance, cronograma y calidad bajo el marco PMBOK 7.ª edición.',
                    'high_level_scope' => $spec['description'],
                    'milestones_summary' => 'H1 Diseño · H2 Construcción · H3 Despliegue controlado',
                    'assumptions' => 'Disponibilidad de equipo técnico y patrocinio ejecutivo activo.',
                    'constraints' => 'Presupuesto anual fijo y cumplimiento estricto WCAG 2.2 AA.',
                    'approved_budget' => $spec['budget'],
                    'development_approach' => $spec['approach']->value,
                    'status' => $spec['charter_status']->value,
                    'sponsor_name' => $isApproved ? $spec['sponsor'] : null,
                    'approved_by_id' => $isApproved ? (string) $pmo->getKey() : null,
                    'approved_by_name' => $isApproved ? $pmo->name : null,
                    'approved_at' => $isApproved ? now()->subDays(25) : null,
                    'approval_notes' => $isApproved ? 'Acta aprobada en comité de portafolio PMO.' : null,
                ],
            );

            Stakeholder::query()->updateOrCreate(
                [
                    'project_id' => $projectId,
                    'name' => 'Representante de '.$spec['sponsor'],
                ],
                [
                    'role' => 'Patrocinador Ejecutivo',
                    'organization' => $spec['sponsor'],
                    'email' => strtolower($spec['code']).'.sponsor@pmbok.local',
                    'power' => StakeholderLevel::Alto->value,
                    'interest' => StakeholderLevel::Alto->value,
                    'engagement_strategy' => Stakeholder::quadrantStrategy(
                        StakeholderLevel::Alto,
                        StakeholderLevel::Alto,
                    ),
                    'expectations' => 'Visibilidad quincenal de valor entregado y riesgos.',
                ],
            );

            Stakeholder::query()->updateOrCreate(
                [
                    'project_id' => $projectId,
                    'name' => 'Comité de Usuarios '.$spec['code'],
                ],
                [
                    'role' => 'Usuarios Clave',
                    'organization' => 'Comunidad Universitaria',
                    'email' => strtolower($spec['code']).'.usuarios@pmbok.local',
                    'power' => StakeholderLevel::Bajo->value,
                    'interest' => StakeholderLevel::Alto->value,
                    'engagement_strategy' => Stakeholder::quadrantStrategy(
                        StakeholderLevel::Bajo,
                        StakeholderLevel::Alto,
                    ),
                    'expectations' => 'Interfaz intuitiva en español y accesible por teclado.',
                ],
            );
        }
    }

    /**
     * @return list<array<string, string>>
     */
    private function buildApprovalsUpTo(ProjectPhase $targetPhase, User $approver): array
    {
        $ordered = ProjectPhase::cases();
        $approvals = [];

        foreach ($ordered as $index => $phase) {
            if ($phase->order() >= $targetPhase->order()) {
                break;
            }

            $next = $ordered[$index + 1] ?? null;
            if ($next === null) {
                break;
            }

            $approvals[] = [
                'from_phase' => $phase->value,
                'to_phase' => $next->value,
                'approved_by_id' => (string) $approver->getKey(),
                'approved_by_name' => $approver->name,
                'approved_at' => now()->subDays(max(1, (5 - $index) * 7))->toIso8601String(),
                'comment' => 'Compuerta aprobada tras verificar entregables obligatorios de '.$phase->label().'.',
            ];
        }

        return $approvals;
    }
}
