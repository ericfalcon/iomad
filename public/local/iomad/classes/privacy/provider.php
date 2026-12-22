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
 * Privacy Subsystem implementation for local_iomad.
 *
 * @package    local_iomad
 * @copyright  2021 Derick Turner
 * @author     Derick Turner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_iomad\privacy;

use core_privacy\local\request\deletion_criteria;
use core_privacy\local\request\helper;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\transform;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\writer;
use context_system;
use context_user;

/**
 * Privacy Subsystem implementation for local_iomad.
 *
 * @package    local_iomad
 * @copyright  2021 Derick Turner
 * @author     Derick Turner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
        \core_privacy\local\metadata\provider,
        \core_privacy\local\request\core_userlist_provider,
        \core_privacy\local\request\plugin\provider {

    /**
     * Return the fields which contain personal data.
     *
     * @param collection $items a reference to the collection to use to store the metadata.
     * @return collection the updated collection of metadata items.
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table(
            'local_iomad_company_users',
            [
                'companyid' => 'privacy:metadata:company_users:companyid',
                'userid' => 'privacy:metadata:company_users:userid',
                'managertype' => 'privacy:metadata:company_users:managertype',
                'departmentid' => 'privacy:metadata:company_users:departmentid',
                'suspended' => 'privacy:metadata:company_users:suspended',
            ],
            'privacy:metadata:company_users'
        );

        $collection->add_database_table(
            'local_iomad_company_license_users',
            [
                'licenseid' => 'privacy:metadata:companylicense_users:licenseid',
                'userid' => 'privacy:metadata:companylicense_users:userid',
                'isusing' => 'privacy:metadata:companylicense_users:isusing',
                'timecompleted' => 'privacy:metadata:companylicense_users:timecompleted',
                'score' => 'privacy:metadata:companylicense_users:score',
                'result' => 'privacy:metadata:companylicense_users:result',
                'courseid' => 'privacy:metadata:companylicense_users:courseid',
                'issuedate' => 'privacy:metadata:companylicense_users:issuedate',
                'groupid' => 'privacy:metadata:companylicense_users:groupid',
            ],
            'privacy:metadata:companylicense_users'
        );

        $collection->add_database_table(
            'local_iomad_tracks',
            [
                'id' => 'privacy:metadata:local_iomad_track:id',
                'courseid' => 'privacy:metadata:local_iomad_track:courseid',
                'coursename' => 'privacy:metadata:local_iomad_track:coursename',
                'userid' => 'privacy:metadata:local_iomad_track:userid',
                'timecompleted' => 'privacy:metadata:local_iomad_track:timecompleted',
                'timeenrolled' => 'privacy:metadata:local_iomad_track:timeenrolled',
                'timestarted' => 'privacy:metadata:local_iomad_track:timestarted',
                'finalscore' => 'privacy:metadata:local_iomad_track:finalscore',
                'companyid' => 'privacy:metadata:local_iomad_track:companyid',
                'licenseid' => 'privacy:metadata:local_iomad_track:licenseid',
                'licensename' => 'privacy:metadata:local_iomad_track:licensename',
                'licenseallocated' => 'privacy:metadata:local_iomad_track:licenseallocated',
            ],
            'privacy:metadata:local_iomad_track'
        );

        $collection->add_database_table(
            'local_iomad_track_certs',
            [
                'id' => 'privacy:metadata:local_iomad_track_certs:id',
                'trackid' => 'privacy:metadata:local_iomad_track_certs:trackid',
                'filename' => 'privacy:metadata:local_iomad_track_certs:filename',
            ],
            'privacy:metadata:local_iomad_track_certs'
        );

        $collection->add_database_table(
            'local_iomad_emails',
            [
                'id' => 'privacy:metadata:local_email:id',
                'templatename' => 'privacy:metadata:local_email:templatename',
                'sent' => 'privacy:metadata:local_email:sent',
                'subject' => 'privacy:metadata:local_email:subject',
                'body' => 'privacy:metadata:local_email:body',
                'courseid' => 'privacy:metadata:local_email:courseid',
                'userid' => 'privacy:metadata:local_email:userid',
                'invoiceid' => 'privacy:metadata:local_email:invoiceid',
                'senderid' => 'privacy:metadata:local_email:senderid',
                'headers' => 'privacy:metadata:local_email:headers',
            ],
            'privacy:metadata:local_email'
        );

        $collection->add_database_table(
            'local_iomad_company_transient_tokens',
            [
                'userid' => 'privacy:metadata:transient_tokens:userid',
                'expires' => 'privacy:metadata:transient_tokens:expires',
                'token' => 'privacy:metadata:transient_tokens:token',
            ],
            'privacy:metadata:transient_tokens'
        );

        return $collection;
    }

    /**
     * Get the list of contexts that contain user information for the specified user.
     *
     * @param int $userid the userid.
     * @return contextlist the list of contexts containing user info for the user.
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        // System context only.
        $sql = "SELECT c.id
                  FROM {context} c
                WHERE contextlevel = :contextlevel";

        $params = [
            'userid'  => $userid,
            'contextlevel'  => CONTEXT_SYSTEM,
        ];
        $contextlist = new contextlist();
        $contextlist->add_from_sql($sql, $params);

        return $contextlist;
    }

    /**
     * Export personal data for the given approved_contextlist. User and context information is contained within the contextlist.
     *
     * @param approved_contextlist $contextlist a list of contexts approved for export.
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;

        if (empty($contextlist->count())) {
            return;
        }

        $user = $contextlist->get_user();

        $context = context_system::instance();

        // Get the company information.
        if ($companies = $DB->get_records('local_iomad_company_users', ['userid' => $user->id])) {
            $companiesout = (object) [];
            $companiesout->companies = $companies;
            writer::with_context($context)->export_data([get_string('companyusers', 'block_iomad_company_admin')], $companiesout);
        }

        // Get the license allocation information.
        if ($licenses = $DB->get_records('local_iomad_company_license_users', ['userid' => $user->id])) {
            $licensesout = (object) [];
            foreach ($licenses as $id => $license) {
                if (!empty($license->issuedate)) {
                    $licenses[$id]->issuedate = transform::datetime($license->issuedate);
                }
                if (!empty($license->timecompleted)) {
                    $licenses[$id]->timecompleted = transform::datetime($license->timecompleted);
                }
            }
            $licensesout->licenses = $licenses;
            writer::with_context($context)->export_data([get_string('licenseusers', 'block_iomad_company_admin')], $licensesout);
        }

        // Get the tracking table entries.
        if ($tracks = $DB->get_records('local_iomad_tracks', ['userid' => $user->id])) {
            $trackout = (object) [];
            $trackout->tracks = [];
            $trackout->certs = [];
            foreach ($tracks as $track) {
                if (!empty($track->timeenrolled)) {
                    $track->timeenrolled = transform::datetime($track->timeenrolled);
                }
                if (!empty($track->timestarted)) {
                    $track->timestarted = transform::datetime($track->timestarted);
                }
                if (!empty($track->timecompleted)) {
                    $track->timecompleted = transform::datetime($track->timecompleted);
                }
                if (!empty($track->timeexpires)) {
                    $track->timeexpires = transform::datetime($track->timeexpires);
                }
                if (!empty($track->licenseallocated)) {
                    $track->licenseallocated = transform::datetime($track->licenseallocated);
                }
                if (!empty($track->modifiedtime)) {
                    $track->modifiedtime = transform::datetime($track->modifiedtime);
                }
                $trackout->tracks[$track->id] = $track;
                if ($certinfos = $DB->get_records('local_iomad_track_certs', ['trackid' => $track->id])) {
                    foreach ($certinfos as $certinfo) {
                        // Export the track info.
                        $trackout->certs[$certinfo->id] = $certinfo;
                    }
                }
            }
            writer::with_context($context)->export_data([get_string('coursecompletions', 'moodle')], $trackout);
        }

        // Get the emails information.
        $emailsql = "SELECT * FROM {local_iomad_emails}
                     WHERE userid = :userid
                     OR senderid = :senderid
                     OR " . $DB->sql_like('headers', ':email');
        $params = ['userid' => $user->id,
                   'senderid' => $user->id,
                   'email' => '%' . $DB->sql_like_escape($user->email) . '%'];
        if ($emails = $DB->get_records_sql($emailsql, $params)) {
            $emailsout = (object) [];
            foreach ($emails as $id => $email) {
                if (!empty($email->modifiedtime)) {
                    $emails[$id]->modifiedtime = transform::datetime($email->modifiedtime);
                }
                if (!empty($email->sent)) {
                    $emails[$id]->sent = transform::datetime($email->sent);
                }
                if (!empty($email->due)) {
                    $emails[$id]->due = transform::datetime($email->due);
                }
            }
            $emailsout->emails = $emails;
            writer::with_context($context)->export_data([get_string('privacy:metadata:local_email', 'local_iomad')], $emailsout);
        }
    }

    /**
     * Delete all data for all users in the specified context.
     *
     * @param \context $context the context to delete in.
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        if (!$context instanceof context_user) {
            return;
        }

        self::delete_user_companies($context->instanceid);
        self::delete_user_tracks($context->instanceid);
        self::delete_user_emails($context->instanceid);
    }

    /**
     * Delete all user data for the specified user, in the specified contexts.
     *
     * @param approved_contextlist $contextlist a list of contexts approved for deletion.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        if (empty($contextlist->count())) {
            return;
        }

        $userid = $contextlist->get_user()->id;
        self::delete_user_companies($userid);
        self::delete_user_tracks($userid);
        self::delete_user_emails($userid);
    }

    /**
     * Get the list of users who have data within a context.
     *
     * @param userlist $userlist The userlist containing the list of users who have data in this context/plugin combination.
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();

        if (!$context instanceof context_user) {
            return;
        }

        $params = [
            'contextid' => $context->id,
            'contextuser' => CONTEXT_USER,
        ];

        $sql = "SELECT cu.userid as userid
                  FROM {local_iomad_company_users} cu
                  JOIN {context} ctx
                       ON ctx.instanceid = cu.userid
                       AND ctx.contextlevel = :contextuser
                 WHERE ctx.id = :contextid";

        $userlist->add_from_sql('userid', $sql, $params);

        $sql = "SELECT lit.userid as userid
                  FROM {local_iomad_tracks} lit
                  JOIN {context} ctx
                       ON ctx.instanceid = lit.userid
                       AND ctx.contextlevel = :contextuser
                 WHERE ctx.id = :contextid";

        $userlist->add_from_sql('userid', $sql, $params);

        $sql = "SELECT e.userid as userid
                  FROM {local_iomad_emails} e
                  JOIN {context} ctx
                       ON ctx.instanceid = e.userid
                       AND ctx.contextlevel = :contextuser
                 WHERE ctx.id = :contextid";

        $userlist->add_from_sql('userid', $sql, $params);
    }

    /**
     * Delete multiple users within a single context.
     *
     * @param approved_userlist $userlist The approved context and user information to delete information for.
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        $context = $userlist->get_context();

        if (!$context instanceof context_user) {
            return;
        }

        foreach ($userlist->get_userids() as $userid) {
            self::delete_user_companies($userid);
            self::delete_user_tracks($userid);
            self::delete_user_emails($userid);
        }
    }

    /**
     * Remove a user from their companies and anonymise their license allocations.
     *
     * @param int $userid
     */
    private static function delete_user_companies(int $userid): void {
        global $DB;

        $DB->delete_records('local_iomad_company_users', ['userid' => $userid]);
        $DB->delete_records('local_iomad_company_transient_tokens', ['userid' => $userid]);
        // The allocation is kept, as it counts as a used license slot.
        $DB->set_field('local_iomad_company_license_users', 'userid', -1, ['userid' => $userid]);
    }

    /**
     * Delete all of the completion records of a user, along with the stored certificates.
     *
     * @param int $userid
     */
    private static function delete_user_tracks(int $userid): void {
        global $DB;

        $fs = get_file_storage();
        $usercontext = context_user::instance($userid, IGNORE_MISSING);

        $trackids = $DB->get_fieldset_select('local_iomad_tracks', 'id', 'userid = :userid', ['userid' => $userid]);
        foreach ($trackids as $trackid) {
            if ($usercontext) {
                $fs->delete_area_files($usercontext->id, 'local_iomad', 'certificate_issue', $trackid);
            }
            $DB->delete_records('local_iomad_track_certs', ['trackid' => $trackid]);
        }
        $DB->delete_records('local_iomad_tracks', ['userid' => $userid]);
    }

    /**
     * Delete all of the emails received by, sent by or copied to a user.
     *
     * @param int $userid
     */
    private static function delete_user_emails(int $userid): void {
        global $DB;

        $select = 'userid = :userid OR senderid = :senderid';
        $params = ['userid' => $userid, 'senderid' => $userid];

        $email = $DB->get_field('user', 'email', ['id' => $userid]);
        if (!empty($email)) {
            $select .= ' OR ' . $DB->sql_like('headers', ':email');
            $params['email'] = '%' . $DB->sql_like_escape($email) . '%';
        }

        $DB->delete_records_select('local_iomad_emails', $select, $params);
    }
}
