<?php

namespace Database\Seeders;

use App\Models\ArchiveBox;
use App\Models\BoxEntry;
use App\Models\BoxMovement;
use App\Models\Department;
use App\Models\LabelTemplate;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $headerAr = "المملكة المغربية\nوزارة الداخلية\nعمالة إقليم بني ملال\nجماعة قصبة تادلة";
        $headerFr = "Royaume du Maroc\nMinistère de l'Intérieur\nProvince de Béni Mellal\nCommune de Kasba Tadla";

        $departmentsData = [
            [
                'code' => 'RH',
                'name_ar' => 'مصلحة الموارد البشرية',
                'name_fr' => 'Service des Ressources Humaines',
                'default_color' => 'emerald',
            ],
            [
                'code' => 'EC',
                'name_ar' => 'مصلحة الحالة المدنية',
                'name_fr' => "Service de l'État Civil",
                'default_color' => 'blue',
            ],
            [
                'code' => 'FIN',
                'name_ar' => 'مصلحة الميزانية والمالية',
                'name_fr' => 'Service du Budget et des Finances',
                'default_color' => 'amber',
            ],
            [
                'code' => 'URB',
                'name_ar' => 'مصلحة التعمير والممتلكات',
                'name_fr' => "Service d'Urbanisme et du Patrimoine",
                'default_color' => 'teal',
            ],
            [
                'code' => 'BO',
                'name_ar' => 'مكتب الضبط والأرشيف العام',
                'name_fr' => "Bureau d'Ordre et Archives Générales",
                'default_color' => 'purple',
            ],
            [
                'code' => 'TECH',
                'name_ar' => 'القسم التقني والصفقات',
                'name_fr' => 'Division Technique et Marchés',
                'default_color' => 'slate',
            ],
        ];

        $departments = [];
        foreach ($departmentsData as $data) {
            $departments[$data['code']] = Department::updateOrCreate(
                ['code' => $data['code']],
                array_merge($data, [
                    'header_ar' => $headerAr,
                    'header_fr' => $headerFr,
                    'is_active' => true,
                ])
            );
        }

        // Default Role-Based Users
        $admin = User::updateOrCreate(
            ['email' => 'admin@ckt.ma'],
            [
                'name' => 'مدير النظام - جماعة قصبة تادلة',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'department_id' => $departments['RH']->id,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'archive@ckt.ma'],
            [
                'name' => 'القيم على الأرشيف الجماعي',
                'password' => Hash::make('password'),
                'role' => 'archivist',
                'department_id' => $departments['BO']->id,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'rh@ckt.ma'],
            [
                'name' => 'موظف مصلحة الموارد البشرية',
                'password' => Hash::make('password'),
                'role' => 'agent',
                'department_id' => $departments['RH']->id,
                'is_active' => true,
            ]
        );

        // Pre-configured Municipal Templates (Moroccan Law 69-99 aligned)
        $templates = [
            // RH
            [
                'dept' => 'RH',
                'name_ar' => 'الكفاءة المهنية',
                'name_fr' => 'Examen d\'Aptitude Professionnelle',
                'title_ar' => 'الكفاءة المهنية برسم سنة 2026',
                'title_fr' => 'Aptitude Professionnelle - Exercice 2026',
                'default_details' => 'ملفات المترشحين • محاضر اللجان الإدارية المتساوية الأعضاء • قرارات التعيين في الدرجة الجديدة',
                'default_color' => 'emerald',
                'default_format' => 'spine-wide',
                'classification_code' => 'RH-01-CAP',
                'retention_years' => 30,
                'final_disposition' => 'conservation',
            ],
            [
                'dept' => 'RH',
                'name_ar' => 'الترقية في الرتبة',
                'name_fr' => "Avancement d'Échelon",
                'title_ar' => 'الترقية في الرتبة برسم سنة 2026',
                'title_fr' => "Avancement d'Échelon - Exercice 2026",
                'default_details' => 'جداول الترقية في الرتبة • قرارات الترقية الفردية والجماعية • البطاقات الفردية للتنقيط',
                'default_color' => 'blue',
                'default_format' => 'spine-wide',
                'classification_code' => 'RH-02-ECH',
                'retention_years' => 30,
                'final_disposition' => 'conservation',
            ],
            [
                'dept' => 'RH',
                'name_ar' => 'الترقية بالاختيار',
                'name_fr' => 'Avancement au Choix',
                'title_ar' => 'الترقية بالاختيار برسم سنة 2026',
                'title_fr' => 'Avancement de Grade au Choix - 2026',
                'default_details' => 'لوائح المستوفين للشروط النظامية • محاضر اللجان المختصة • قرارات الترقية بالاختيار',
                'default_color' => 'amber',
                'default_format' => 'spine-wide',
                'classification_code' => 'RH-03-CHX',
                'retention_years' => 30,
                'final_disposition' => 'conservation',
            ],
            [
                'dept' => 'RH',
                'name_ar' => 'لائحة المتقاعدين',
                'name_fr' => 'Liste des Retraités',
                'title_ar' => 'لائحة الموظفين المحالين على التقاعد',
                'title_fr' => 'Liste des Fonctionnaires Admis à la Retraite',
                'default_details' => "1. السيد: محمد بن أحمد الإدريسي - متصرف من الدرجة الثانية (31/12/2026)\n2. السيدة: فاطمة الزهراء العلوي - محرر من الدرجة الأولى (31/12/2026)\n3. السيد: عبد القادر التادلي - تقني من الدرجة الأولى (31/12/2026)\n4. السيد: الحسن بن مبارك - مساعد تقني من الدرجة الأولى (31/12/2026)",
                'default_color' => 'red',
                'default_format' => 'cover-a5',
                'classification_code' => 'RH-04-RET',
                'retention_years' => 50,
                'final_disposition' => 'conservation',
            ],
            [
                'dept' => 'RH',
                'name_ar' => 'ملفات المتقاعدين (CMR/RCAR)',
                'name_fr' => 'Dossiers de Retraite (CMR/RCAR)',
                'title_ar' => 'أرشيف ملفات الموظفين المتقاعدين',
                'title_fr' => 'Archives des Dossiers de Retraite (CMR / RCAR)',
                'default_details' => 'قرارات الإحالة على التقاعد لبلوغ حد السن • شهادات إيقاف الراتب • مراسلات الصندوق المغربي للتقاعد (CMR) والنظام الجماعي (RCAR)',
                'default_color' => 'red',
                'default_format' => 'spine-narrow',
                'classification_code' => 'RH-05-CMR',
                'retention_years' => 50,
                'final_disposition' => 'conservation',
            ],
            [
                'dept' => 'RH',
                'name_ar' => 'الرخص والتغيبات',
                'name_fr' => 'Congés et Absences',
                'title_ar' => 'الرخص الإدارية والمرضية والاستثنائية',
                'title_fr' => 'Congés Administratifs, de Maladie et Exceptionnels',
                'default_details' => 'مقررات الرخص السنوية • الشواهد الطبية ورخص المرض • رخص الولادة والرضاعة',
                'default_color' => 'slate',
                'default_format' => 'spine-narrow',
                'classification_code' => 'RH-06-CNG',
                'retention_years' => 5,
                'final_disposition' => 'elimination',
            ],
            // EC
            [
                'dept' => 'EC',
                'name_ar' => 'سجلات الولادات والوفيات',
                'name_fr' => 'Registres des Naissances et Décès',
                'title_ar' => 'سجلات الحالة المدنية (الولادات والوفيات)',
                'title_fr' => "Registres d'État Civil (Naissances & Décès)",
                'default_details' => 'سجلات التصريحات بالولادة • سجلات الوفيات • الأحكام التصريحية والتنقيحية',
                'default_color' => 'blue',
                'default_format' => 'spine-wide',
                'classification_code' => 'EC-01-REG',
                'retention_years' => 100,
                'final_disposition' => 'conservation',
            ],
            // FIN
            [
                'dept' => 'FIN',
                'name_ar' => 'الحساب الإداري والميزانية',
                'name_fr' => 'Compte Administratif et Budget',
                'title_ar' => 'وثائق الميزانية والحساب الإداري',
                'title_fr' => 'Budget Communal et Compte Administratif',
                'default_details' => 'مشروع الميزانية المصادق عليه • الحوالات والأوامر بالأداء • بيانات الالتزام بالنفقات',
                'default_color' => 'amber',
                'default_format' => 'spine-wide',
                'classification_code' => 'FIN-01-BUD',
                'retention_years' => 15,
                'final_disposition' => 'tri',
            ],
            // URB
            [
                'dept' => 'URB',
                'name_ar' => 'رخص البناء والتجزئات',
                'name_fr' => 'Autorisations de Construire et Lotissements',
                'title_ar' => 'ملفات رخص البناء وشهادات المطابقة',
                'title_fr' => 'Dossiers de Permis de Construire et Conformité',
                'default_details' => 'التصاميم المعمارية المصادق عليها • محاضر لجان التعمير • رخص السكن وشهادات المطابقة',
                'default_color' => 'teal',
                'default_format' => 'spine-wide',
                'classification_code' => 'URB-01-PER',
                'retention_years' => 30,
                'final_disposition' => 'conservation',
            ],
            // BO
            [
                'dept' => 'BO',
                'name_ar' => 'المراسلات الواردة والصادرة',
                'name_fr' => 'Courriers Arrivée et Départ',
                'title_ar' => 'سجلات وملفات المراسلات الإدارية',
                'title_fr' => 'Courrier Administratif Arrivée / Départ',
                'default_details' => 'المراسلات الرسمية مع العمالة والوزارات • الدوريات والمناشير • محاضر دورات المجلس الجماعي',
                'default_color' => 'purple',
                'default_format' => 'spine-narrow',
                'classification_code' => 'BO-01-COR',
                'retention_years' => 10,
                'final_disposition' => 'tri',
            ],
            // TECH
            [
                'dept' => 'TECH',
                'name_ar' => 'الصفقات العمومية وسندات الطلب',
                'name_fr' => 'Marchés Publics et Bons de Commande',
                'title_ar' => 'ملفات الصفقات العمومية والأشغال',
                'title_fr' => 'Dossiers des Marchés Publics et Travaux',
                'default_details' => 'دفاتر التحملات (CPS) • محاضر فتح الأظرفة • أوامر بالخدمة ومحاضر الاستلام المؤقت والنهائي',
                'default_color' => 'slate',
                'default_format' => 'spine-wide',
                'classification_code' => 'TECH-01-MAR',
                'retention_years' => 15,
                'final_disposition' => 'conservation',
            ],
        ];

        $seededTemplates = [];
        foreach ($templates as $tpl) {
            $dept = $departments[$tpl['dept']];
            unset($tpl['dept']);
            $seededTemplates[$tpl['classification_code']] = LabelTemplate::updateOrCreate(
                [
                    'department_id' => $dept->id,
                    'classification_code' => $tpl['classification_code'],
                ],
                array_merge($tpl, [
                    'department_id' => $dept->id,
                    'language_mode' => 'ar',
                    'is_system' => true,
                ])
            );
        }

        // Seed Sample Archive Boxes (only if table is empty to avoid duplicates)
        if (ArchiveBox::count() === 0) {
            $rh = $departments['RH'];
            $fin = $departments['FIN'];

            $box1 = ArchiveBox::create([
                'department_id' => $rh->id,
                'template_id' => $seededTemplates['RH-01-CAP']->id,
                'created_by' => $admin->id,
                'archive_code' => 'CKT-RH-2026-0001',
                'cote_archive' => 'RH-01-CAP/2026',
                'year' => 2026,
                'box_number' => 1,
                'box_label' => 'علبة رقم: 01',
                'title_ar' => 'الكفاءة المهنية برسم سنة 2026',
                'title_fr' => 'Aptitude Professionnelle - Exercice 2026',
                'details' => 'ملفات المترشحين • محاضر اللجان الإدارية المتساوية الأعضاء • قرارات التعيين في الدرجة الجديدة',
                'language_mode' => 'bi',
                'room' => 'قاعة الأرشيف 1',
                'cabinet' => 'خزانة A',
                'shelf' => 'رف 02',
                'retention_years' => 30,
                'final_disposition' => 'conservation',
                'status' => 'archived',
                'format' => 'spine-wide',
                'color' => 'emerald',
                'show_logo' => true,
                'show_department' => true,
                'show_qr' => true,
                'style_theme' => 'classic',
                'print_count' => 1,
                'last_printed_at' => now()->subDays(3),
            ]);

            $box2 = ArchiveBox::create([
                'department_id' => $rh->id,
                'template_id' => $seededTemplates['RH-04-RET']->id,
                'created_by' => $admin->id,
                'archive_code' => 'CKT-RH-2026-0002',
                'cote_archive' => 'RH-04-RET/2026',
                'year' => 2026,
                'box_number' => 2,
                'box_label' => 'علبة رقم: 02',
                'title_ar' => 'لائحة الموظفين المحالين على التقاعد برسم سنة 2026',
                'title_fr' => 'Liste des Fonctionnaires Admis à la Retraite - 2026',
                'details' => "1. السيد: محمد بن أحمد الإدريسي - متصرف من الدرجة الثانية (31/12/2026)\n2. السيدة: فاطمة الزهراء العلوي - محرر من الدرجة الأولى (31/12/2026)\n3. السيد: عبد القادر التادلي - تقني من الدرجة الأولى (31/12/2026)\n4. السيد: الحسن بن مبارك - مساعد تقني من الدرجة الأولى (31/12/2026)",
                'language_mode' => 'ar',
                'room' => 'قاعة الأرشيف 1',
                'cabinet' => 'خزانة B',
                'shelf' => 'رف 03',
                'retention_years' => 50,
                'final_disposition' => 'conservation',
                'status' => 'lent',
                'format' => 'cover-a5',
                'color' => 'red',
                'show_logo' => true,
                'show_department' => true,
                'show_qr' => true,
                'style_theme' => 'classic',
                'print_count' => 2,
                'last_printed_at' => now()->subDay(),
            ]);

            $retirees = [
                ['full_name' => 'محمد بن أحمد الإدريسي', 'reference_no' => 'PPR-104521', 'grade_or_subject' => 'متصرف من الدرجة الثانية', 'entry_date' => '31/12/2026'],
                ['full_name' => 'فاطمة الزهراء العلوي', 'reference_no' => 'PPR-109834', 'grade_or_subject' => 'محرر من الدرجة الأولى', 'entry_date' => '31/12/2026'],
                ['full_name' => 'عبد القادر التادلي', 'reference_no' => 'PPR-112098', 'grade_or_subject' => 'تقني من الدرجة الأولى', 'entry_date' => '31/12/2026'],
                ['full_name' => 'الحسن بن مبارك', 'reference_no' => 'PPR-115432', 'grade_or_subject' => 'مساعد تقني من الدرجة الأولى', 'entry_date' => '31/12/2026'],
            ];
            foreach ($retirees as $i => $row) {
                BoxEntry::create(array_merge($row, [
                    'archive_box_id' => $box2->id,
                    'sort_order' => $i + 1,
                ]));
            }

            // Sample active checkout (overdue alert demo!)
            BoxMovement::create([
                'archive_box_id' => $box2->id,
                'recorded_by' => $admin->id,
                'borrower_name' => 'السيد رشيد الناصري',
                'borrower_service' => 'مكتب تدبير المعاشات والمنازعات',
                'purpose' => 'مراجعة ملفات الإحالة على الصندوق المغربي للتقاعد (CMR)',
                'checked_out_at' => now()->subDays(10),
                'due_at' => now()->subDays(2)->toDateString(),
            ]);

            ArchiveBox::create([
                'department_id' => $fin->id,
                'template_id' => $seededTemplates['FIN-01-BUD']->id,
                'created_by' => $admin->id,
                'archive_code' => 'CKT-FIN-2025-0001',
                'cote_archive' => 'FIN-01-BUD/2025',
                'year' => 2025,
                'box_number' => 1,
                'box_label' => 'علبة رقم: 01',
                'title_ar' => 'الحساب الإداري والميزانية برسم سنة 2025',
                'title_fr' => 'Compte Administratif et Budget - 2025',
                'details' => 'الحوالات المصروفة • بيانات الالتزام • مصادقة سلطة الوصاية',
                'language_mode' => 'bi',
                'room' => 'قاعة الأرشيف 2',
                'cabinet' => 'خزانة C',
                'shelf' => 'رف 01',
                'retention_years' => 15,
                'final_disposition' => 'tri',
                'status' => 'archived',
                'format' => 'spine-wide',
                'color' => 'amber',
                'show_logo' => true,
                'show_department' => true,
                'show_qr' => true,
                'style_theme' => 'classic',
                'print_count' => 1,
                'last_printed_at' => now()->subDays(14),
            ]);
        }
    }
}
