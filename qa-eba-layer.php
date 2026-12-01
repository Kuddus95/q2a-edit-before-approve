<?php

class qa_html_theme_layer extends qa_html_theme_base
{

	public function head_script()
	{
		parent::head_script();

		if ($this->request !== 'eba-edit')
			return;

		$postid = (int) qa_get('id');
		if (!$postid)
			return;

		$post = qa_db_read_one_assoc(
			qa_db_query_sub('SELECT type FROM ^posts WHERE postid=#', $postid),
			true
		);
		if (!$post || !preg_match('/^([QAC])_QUEUED$/', $post['type'], $matches))
			return;

		$editoropts = array('Q' => 'editor_for_qs', 'A' => 'editor_for_as', 'C' => 'editor_for_cs');
		$editorname = qa_opt($editoropts[$matches[1]]);

		if (!$editorname || !qa_opt('q2apro_sceditor_enabled'))
			return;

		$editor = qa_load_module('editor', $editorname);
		if (!$editor || !is_object($editor) || !is_a($editor, 'qa_sceditor'))
			return;

		// The SCEditor module sets urltoroot in load_module().
		if (empty($editor->urltoroot))
			return;

		$root = $editor->urltoroot;
		$script = 'jquery.sceditor.min.js';
		$plugin = qa_opt('q2apro_sceditor_editorplugin');
		if ($plugin === 'xhtml')
			$script = 'jquery.sceditor.xhtml.min.js';
		elseif ($plugin === 'bbcode')
			$script = 'jquery.sceditor.bbcode.min.js';

		$theme = qa_opt('q2apro_sceditor_editortheme');
		if (!$theme)
			$theme = 'square.min.css';

		$this->output('<link rel="stylesheet" type="text/css" href="' . qa_html($root . 'themes/' . $theme) . '" />');
		$this->output('<script type="text/javascript" src="' . qa_html($root . 'minified/' . $script) . '"></script>');

		$locale = qa_opt('q2apro_sceditor_editorlocale');
		if ($locale && $locale !== 'en')
			$this->output('<script type="text/javascript" src="' . qa_html($root . 'languages/' . $locale . '.js') . '"></script>');
	}
	

	public function q_item_buttons($q_item)
	{
		if ($this->template === 'admin' && qa_request_part(1) === 'moderate'
			&& qa_get_logged_in_level() >= QA_USER_LEVEL_MODERATOR
			&& isset($q_item['raw']['postid'])
		) {
			$raw = $q_item['raw'];
			$realid = !empty($raw['opostid']) ? (int) $raw['opostid'] : (int) $raw['postid'];
			$url = qa_path_html('eba-edit', array('id' => $realid));

			$q_item['form']['buttons']['eba_edit'] = array(
				'tags' => 'class="qa-eba-edit-button" onclick="window.location=\'' . $url . '\'; return false;"',
				'label' => '&#9998; Edit & Approve',
			);
		}

		parent::q_item_buttons($q_item);
	}
}
