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
 * English strings for local_abcld.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['abcld:manage'] = 'Edit the ABC Learning Design storyboard';
$string['abcld:view'] = 'View the ABC Learning Design storyboard';
$string['addcard'] = 'Add a learning activity';
$string['addsection'] = 'Add a section';
$string['addweek'] = 'Add a week';
$string['advice_dominant'] = '{$a->type} represents {$a->percent}% of the learning time: consider varying the learning types.';
$string['advice_emptyweek'] = 'Unit {$a} is empty, between units that have activities.';
$string['advice_heavyweek'] = 'Unit {$a->week} is heavy: {$a->minutes} min against an average of {$a->average} min.';
$string['advice_missing'] = 'No activity of type: {$a}. Is that intended?';
$string['advice_noduration'] = '"{$a}" has no learning time.';
$string['advice_none'] = 'No advice: the storyboard looks balanced.';
$string['advice_noobjective'] = '"{$a}" has no learning objective.';
$string['analysis'] = 'Analysis and advice';
$string['carddeleted'] = 'Learning activity deleted.';
$string['carddescription'] = 'Description';
$string['cardduration'] = 'Student learning time (minutes)';
$string['cardduration_help'] = 'Estimated time a student spends on this activity, in minutes.';
$string['cardmodality'] = 'Modality';
$string['cardobjective'] = 'Learning objective';
$string['cardobjective_help'] = 'What the student should be able to do after this activity.';
$string['cardsaved'] = 'Learning activity saved.';
$string['cardsection'] = 'Section';
$string['cardtitle'] = 'Title';
$string['cardtype'] = 'Learning type';
$string['cardtype_help'] = 'Choose the ABC Learning Design learning type that best describes what the student does: acquisition, collaboration, discussion, investigation, practice or production.';
$string['cardweek'] = 'Week';
$string['chart'] = 'Type-timeline';
$string['charthelp'] = 'Student learning time per week or section, split by learning type';
$string['confirmdelete'] = 'Delete the learning activity "{$a}"?';
$string['dominantthreshold'] = 'Dominant learning type threshold (%)';
$string['dominantthreshold_desc'] = 'The balance checker warns when one learning type exceeds this share of the total learning time.';
$string['draghelp'] = 'Drag and drop the cards to reorder them or move them to another week or section.';
$string['editcard'] = 'Edit learning activity';
$string['emptyweek'] = 'No activity yet.';
$string['exportcsv'] = 'Export CSV (spreadsheet)';
$string['exportjson'] = 'Export JSON (ABC Scéno)';
$string['exportpdf'] = 'Export PDF';
$string['formatnosections'] = 'This course format has no sections, so the course cannot be generated from the storyboard.';
$string['generate'] = 'Generate the course';
$string['generateconfirm'] = 'Generate the course sections and hidden activities from this storyboard?';
$string['generated'] = '{$a->created} activities created, {$a->skipped} skipped, {$a->failed} failed.';
$string['generatefailed'] = 'Could not create "{$a->title}": {$a->error}';
$string['generatehelp'] = 'Create one course section per column and one hidden activity per card (Page for acquisition and investigation, Forum for collaboration and discussion, Assignment for practice and production). Cards already generated are skipped, so you can run this again after adding cards.';
$string['import'] = 'Import';
$string['importbadfile'] = 'This file is not an ABC Scéno scenario.';
$string['imported'] = '{$a->added} activities imported, {$a->skipped} duplicates skipped, {$a->replaced} unrecognised values replaced by a default. ICAP levels, restrictions, links and tutoring data are not imported.';
$string['importfile'] = 'JSON or CSV file';
$string['importfile_help'] = 'A scenario saved by ABC Scéno (.json), or a spreadsheet saved as CSV with at least an "Activité" (or "Titre") column. Excel workbooks must be saved as CSV first.';
$string['importnocards'] = 'No activity found in this file.';
$string['importnotitlecolumn'] = 'No "Activité" or "Titre" column found in the first line of the file.';
$string['importreplace'] = 'Replace the storyboard';
$string['importreplacedesc'] = 'Delete the current cards first (activities already in the course are kept)';
$string['importtitle'] = 'Import from ABC Scéno';
$string['importtoomany'] = 'The file has more than {$a} activities.';
$string['intro'] = 'Storyboard your course with the ABC Learning Design method: place learning activities on the weeks or sections of your course, using the six learning types.';
$string['invalidduration'] = 'Enter a duration between 0 and 10080 minutes.';
$string['invalidtype'] = 'Invalid learning type.';
$string['invalidweek'] = 'Enter a number between 1 and 100.';
$string['minutes'] = 'min';
$string['modality_asynchronous'] = 'Asynchronous distance';
$string['modality_inperson'] = 'In person';
$string['modality_synchronous'] = 'Synchronous distance';
$string['nocards'] = 'This storyboard is empty. Start by adding the learning activities of your course.';
$string['pluginname'] = 'ABC Learning Design';
$string['privacy:metadata'] = 'The ABC Learning Design plugin stores course design data only and no personal data.';
$string['sectionnumber'] = 'Section {$a}';
$string['type_acquisition'] = 'Acquisition';
$string['type_acquisition_desc'] = 'Learning by reading, watching and listening.';
$string['type_collaboration'] = 'Collaboration';
$string['type_collaboration_desc'] = 'Learning by working with others to produce something together.';
$string['type_discussion'] = 'Discussion';
$string['type_discussion_desc'] = 'Learning through questioning, debating and exchanging ideas.';
$string['type_investigation'] = 'Investigation';
$string['type_investigation_desc'] = 'Learning by exploring, analysing and evaluating resources.';
$string['type_practice'] = 'Practice';
$string['type_practice_desc'] = 'Learning by doing, applying knowledge in a specific context.';
$string['type_production'] = 'Production';
$string['type_production_desc'] = 'Learning by creating an artefact such as a report, design or presentation.';
$string['weeknumber'] = 'Week {$a}';
