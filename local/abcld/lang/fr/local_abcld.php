<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.


/**
 * French strings for local_abcld.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['abcld:manage'] = 'Modifier le storyboard ABC Learning Design';
$string['abcld:view'] = 'Voir le storyboard ABC Learning Design';
$string['addcard'] = 'Ajouter une activité d’apprentissage';
$string['addsection'] = 'Ajouter une section';
$string['addweek'] = 'Ajouter une semaine';
$string['advice_dominant'] = '{$a->type} représente {$a->percent} % du temps d’apprentissage : pensez à varier les types d’apprentissage.';
$string['advice_emptyweek'] = 'L’unité {$a} est vide, entre des unités qui comportent des activités.';
$string['advice_heavyweek'] = 'L’unité {$a->week} est chargée : {$a->minutes} min pour une moyenne de {$a->average} min.';
$string['advice_missing'] = 'Aucune activité de type : {$a}. Est-ce voulu ?';
$string['advice_noduration'] = '« {$a} » n’a pas de temps d’apprentissage.';
$string['advice_none'] = 'Aucun conseil : le storyboard semble équilibré.';
$string['advice_noobjective'] = '« {$a} » n’a pas d’objectif d’apprentissage.';
$string['analysis'] = 'Analyse et conseils';
$string['carddeleted'] = 'Activité d’apprentissage supprimée.';
$string['carddescription'] = 'Description';
$string['cardduration'] = 'Temps d’apprentissage de l’étudiant (minutes)';
$string['cardduration_help'] = 'Temps estimé que l’étudiant consacre à cette activité, en minutes.';
$string['cardmodality'] = 'Modalité';
$string['cardobjective'] = 'Objectif d’apprentissage';
$string['cardobjective_help'] = 'Ce que l’étudiant doit être capable de faire après cette activité.';
$string['cardsaved'] = 'Activité d’apprentissage enregistrée.';
$string['cardsection'] = 'Section';
$string['cardtitle'] = 'Titre';
$string['cardtype'] = 'Type d’apprentissage';
$string['cardtype_help'] = 'Choisissez le type d’apprentissage ABC Learning Design qui décrit le mieux ce que fait l’étudiant : acquisition, collaboration, discussion, investigation, pratique ou production.';
$string['cardweek'] = 'Semaine';
$string['chart'] = 'Profil des types d’apprentissage';
$string['charthelp'] = 'Temps d’apprentissage par semaine ou section, réparti par type d’apprentissage';
$string['confirmdelete'] = 'Supprimer l’activité d’apprentissage « {$a} » ?';
$string['dominantthreshold'] = 'Seuil de type d’apprentissage dominant (%)';
$string['dominantthreshold_desc'] = 'Le vérificateur d’équilibre alerte quand un type d’apprentissage dépasse cette part du temps total.';
$string['draghelp'] = 'Glissez-déposez les cartes pour les réordonner ou les déplacer vers une autre semaine ou section.';
$string['editcard'] = 'Modifier l’activité d’apprentissage';
$string['emptyweek'] = 'Aucune activité pour le moment.';
$string['exportcsv'] = 'Exporter en CSV (tableur)';
$string['exportjson'] = 'Exporter en JSON (ABC Scéno)';
$string['exportpdf'] = 'Exporter en PDF';
$string['formatnosections'] = 'Ce format de cours n’a pas de sections : le cours ne peut pas être généré depuis le storyboard.';
$string['generate'] = 'Générer le cours';
$string['generateconfirm'] = 'Générer les sections et les activités masquées du cours à partir de ce storyboard ?';
$string['generated'] = '{$a->created} activités créées, {$a->skipped} ignorées, {$a->failed} en échec.';
$string['generatefailed'] = 'Impossible de créer « {$a->title} » : {$a->error}';
$string['generatehelp'] = 'Crée une section de cours par colonne et une activité masquée par carte (Page pour acquisition et investigation, Forum pour collaboration et discussion, Devoir pour pratique et production). Les cartes déjà générées sont ignorées : vous pouvez relancer la génération après avoir ajouté des cartes.';
$string['import'] = 'Importer';
$string['importbadfile'] = 'Ce fichier n’est pas un scénario ABC Scéno.';
$string['imported'] = '{$a->added} activités importées, {$a->skipped} doublons ignorés, {$a->replaced} valeurs non reconnues remplacées par défaut. Les niveaux ICAP, restrictions, liens et données tutorales ne sont pas importés.';
$string['importfile'] = 'Fichier JSON ou CSV';
$string['importfile_help'] = 'Un scénario enregistré par ABC Scéno (.json), ou un tableur enregistré en CSV avec au moins une colonne « Activité » (ou « Titre »). Un classeur Excel doit d’abord être enregistré en CSV.';
$string['importnocards'] = 'Aucune activité trouvée dans ce fichier.';
$string['importnotitlecolumn'] = 'Aucune colonne « Activité » ou « Titre » sur la première ligne du fichier.';
$string['importreplace'] = 'Remplacer le storyboard';
$string['importreplacedesc'] = 'Supprimer d’abord les cartes actuelles (les activités déjà créées dans le cours sont conservées)';
$string['importtitle'] = 'Importer depuis ABC Scéno';
$string['importtoomany'] = 'Le fichier contient plus de {$a} activités.';
$string['intro'] = 'Concevez votre cours avec la méthode ABC Learning Design : placez les activités d’apprentissage sur les semaines ou sections du cours, à l’aide des six types d’apprentissage.';
$string['invalidduration'] = 'Saisissez une durée comprise entre 0 et 10080 minutes.';
$string['invalidtype'] = 'Type d’apprentissage invalide.';
$string['invalidweek'] = 'Saisissez un nombre compris entre 1 et 100.';
$string['minutes'] = 'min';
$string['modality_asynchronous'] = 'Distanciel asynchrone';
$string['modality_inperson'] = 'Présentiel';
$string['modality_synchronous'] = 'Distanciel synchrone';
$string['nocards'] = 'Ce storyboard est vide. Commencez par ajouter les activités d’apprentissage de votre cours.';
$string['pluginname'] = 'ABC Learning Design';
$string['privacy:metadata'] = 'Le plugin ABC Learning Design ne stocke que des données de conception de cours, aucune donnée personnelle.';
$string['sectionnumber'] = 'Section {$a}';
$string['type_acquisition'] = 'Acquisition';
$string['type_acquisition_desc'] = 'Apprendre en lisant, regardant et écoutant.';
$string['type_collaboration'] = 'Collaboration';
$string['type_collaboration_desc'] = 'Apprendre en travaillant avec d’autres pour produire ensemble.';
$string['type_discussion'] = 'Discussion';
$string['type_discussion_desc'] = 'Apprendre en questionnant, débattant et échangeant des idées.';
$string['type_investigation'] = 'Investigation';
$string['type_investigation_desc'] = 'Apprendre en explorant, analysant et évaluant des ressources.';
$string['type_practice'] = 'Pratique';
$string['type_practice_desc'] = 'Apprendre en faisant, en appliquant ses connaissances dans un contexte précis.';
$string['type_production'] = 'Production';
$string['type_production_desc'] = 'Apprendre en créant un livrable : rapport, conception, présentation.';
$string['weeknumber'] = 'Semaine {$a}';
