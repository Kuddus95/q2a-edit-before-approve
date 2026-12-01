<?php
/*
	Plugin Name: Edit Before Approve
	Plugin URI: https://github.com/Kuddus95/q2a-edit-before-approve
	Plugin Description: Edit any question, Answer and Comment befroe Approval
	Plugin Version: 2.0
	Plugin Date: 2026-11-24
	Plugin Author: Aman
	Plugin License: GPLv2
	Plugin Minimum Question2Answer Version: 1.7
*/

if (!defined('QA_VERSION')) {
	header('Location: ../../');
	exit;
}

qa_register_plugin_layer('qa-eba-layer.php', 'Edit Before Approve Layer');
qa_register_plugin_module('page', 'qa-eba-page.php', 'qa_eba_page', 'Edit Before Approve Page');
