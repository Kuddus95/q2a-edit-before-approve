<?php

class qa_eba_page
{
	public function match_request($request)
	{
		return $request === 'eba-edit';
	}

	public function process_request($request)
	{
		require_once QA_INCLUDE_DIR . 'app/posts.php';
		require_once QA_INCLUDE_DIR . 'app/format.php';

		$qa_content = qa_content_prepare();
		$qa_content['title'] = 'Edit before Approve';

		$userid = qa_get_logged_in_userid();

		if (!isset($userid) || qa_get_logged_in_level() < QA_USER_LEVEL_MODERATOR) {
			$qa_content['error'] = 'You can not see this page.';
			return $qa_content;
		}

		$postid = (int) qa_get('id');
		$post = $postid
			? qa_db_read_one_assoc(qa_db_query_sub('SELECT * FROM ^posts WHERE postid=#', $postid), true)
			: null;

		if (!$post || !preg_match('/^([QAC])_QUEUED$/', $post['type'], $m)) {
			$qa_content['error'] = 'The post is not found (ID: ' . (int) $postid
				. ($post ? ',Type: ' . qa_html($post['type']) : '') . ')';
			return $qa_content;
		}

		$basetype = $m[1];
		$isq = ($basetype === 'Q');
		$formcode = 'eba-edit-' . $postid;
		$backurl = qa_path_html('admin/moderate');
		$error = null;

		$editoropt = array('Q' => 'editor_for_qs', 'A' => 'editor_for_as', 'C' => 'editor_for_cs');
		$editorname = qa_opt($editoropt[$basetype]);
		$editcontent = $post['content'];
		$editformat = $post['format'];

		// Let Q2A select the configured editor and preserve its native content format.
		$editor = qa_load_editor($editcontent, $editformat, $editorname);


		// Category list
		$catoptions = array();
		if ($isq) {
			$cats = qa_db_read_all_assoc(qa_db_query_sub('SELECT categoryid, parentid, title FROM ^categories'));
			$bykey = array();
			foreach ($cats as $c)
				$bykey[$c['categoryid']] = $c;
			foreach ($cats as $c) {
				$path = $c['title'];
				$p = $c['parentid'];
				$guard = 0;
				while ($p && isset($bykey[$p]) && $guard++ < 10) {
					$path = $bykey[$p]['title'] . ' / ' . $path;
					$p = $bykey[$p]['parentid'];
				}
				$catoptions[$c['categoryid']] = $path;
			}
			asort($catoptions);
			$catoptions = array('' => '— No Category—') + $catoptions;
		}

		$title = $post['title'];
		$tags = $post['tags'];
		$catid = $post['categoryid'];

		if (qa_clicked('eba_save')) {
			if (!qa_check_form_security_code($formcode, qa_post_text('code'))) {
				$error = 'Session time out. Please Reload the page and try again';
			} else {
				$read = $editor->read_post('eba_content');
				$content = $read['content'];
				$format = $read['format'];

				if ($isq) {
					$title = qa_post_text('eba_title');
					$tags = qa_post_text('eba_tags');
					$catid = qa_post_text('eba_category');
				}
				
				if ($isq && trim($title) !== '') {
                    $title = rtrim($title);
                
                    if (!preg_match('/[?।.]$/u', $title)) {
                        $title .= '?';
                    }
                }       

				if ($isq && trim($title) === '')
					$error = 'Title can not be empty';
				elseif (!$isq && trim($content) === '')
					$error = 'Text can not be empty';

				if ($error === null) {
					qa_post_set_content($postid, $isq ? $title : null, $content, $format, $isq ? $tags : null, null, null, $userid);

					if ($isq && count($catoptions) > 1 && (int) $catid !== (int) $post['categoryid'])
						qa_post_set_category($postid, strlen($catid) ? (int) $catid : null, $userid);

					qa_post_set_status($postid, QA_POST_STATUS_NORMAL, $userid);

					qa_redirect('admin/moderate');
				}
			}
		}

		$fields = array();

		if ($isq) {
			$fields['title'] = array(
				'label' => 'Title',
				'tags' => 'name="eba_title"',
				'value' => qa_html($title),
			);
		}

		$fields['content'] = qa_editor_load_field($editor, $qa_content, $editcontent, $editformat, 'eba_content', 12, false, true);
		$fields['content']['label'] = 'Details';

		if ($isq) {
			$fields['tags'] = array(
				'label' => 'Tags (seperate with comma)',
				'tags' => 'name="eba_tags"',
				'value' => qa_html($tags),
			);

			if (count($catoptions) > 1) {
				$fields['category'] = array(
					'label' => 'Category',
					'type' => 'select',
					'tags' => 'name="eba_category"',
					'options' => $catoptions,
					'value' => isset($catoptions[$catid]) ? $catoptions[$catid] : $catoptions[''],
				);
			}
		}

		if ($error !== null)
			$qa_content['error'] = qa_html($error);

		$qa_content['form'] = array(
			'tags' => 'method="post" action="' . qa_self_html() . '"',
			'style' => 'tall',
			'fields' => $fields,
			'buttons' => array(
				'save' => array(
					'tags' => 'name="eba_save"',
					'label' => 'Save and Approve',
				),
				'cancel' => array(
					'tags' => 'onclick="window.location=\'' . $backurl . '\'; return false;"',
					'label' => 'Cancel',
				),
			),
			'hidden' => array(
				'code' => qa_get_form_security_code($formcode),
			),
		);

		return $qa_content;
	}
}
