<?php

$GLOBALS['TL_DCA']['tl_module']['fields']['tilastot_round'] = array(
	'label'                   => &$GLOBALS['TL_LANG']['tl_module']['tilastot_round'],
	'exclude'                 => true,
	'search'                  => true,
	'inputType'               => 'select',
	'options_callback'        => array('App\\Model\\Rounds', 'findForSelect'),
	'eval'										 => array('onchange' => 'Backend.autoSubmit(\'tl_module\')'),
	'sql'                     => "varchar(64) NOT NULL default ''"
);
$GLOBALS['TL_DCA']['tl_module']['fields']['tilastot_table_rows'] = array(
	'label'                   => &$GLOBALS['TL_LANG']['tl_module']['tilastot_table_rows'],
	'exclude'                 => true,
	'inputType'               => 'text',
	'eval'                    => array('mandatory' => false, 'rgxp' => 'numeric', 'tl_class' => 'w50'),
	'sql'                     => "int(3) NULL"
);
$GLOBALS['TL_DCA']['tl_module']['fields']['tilastot_my_team'] = array(
	'label'                   => &$GLOBALS['TL_LANG']['tl_module']['tilastot_my_team'],
	'exclude'                 => true,
	'inputType'               => 'select',
	'options_callback'        => array('App\\Model\\Standings', 'findTeamsForSelect'),
	'eval'                    => array('tl_class' => 'w50'),
	'sql'                     => "int(5) NULL"
);

$GLOBALS['TL_DCA']['tl_module']['fields']['tilastot_standings_columns'] = array(
	'label'                   => &$GLOBALS['TL_LANG']['tl_module']['tilastot_standings_columns'],
	'inputType'               => 'checkboxWizard',
	'options_callback'        => array('App\\Model\\Standings', 'findColumnsForSelect'),
	'reference'               => &$GLOBALS['TL_LANG']['tilastot_standings_columns'],
	'eval'                    => array('multiple' => true, 'tl_class' => 'clr'),
	'sql'                     => "blob NULL"
);
$GLOBALS['TL_DCA']['tl_module']['fields']['tilastot_config_json'] = array(
	'label'                   => &$GLOBALS['TL_LANG']['tl_module']['tilastot_config_json'],
	'inputType'               => 'textarea',
	'reference'               => &$GLOBALS['TL_LANG']['tilastot_config_json'],
	'eval'                    => array('style' => 'height:60px', 'preserveTags' => true, 'rte' => 'ace|html', 'tl_class' => 'clr'),
	'sql'                     => "text NULL"
);
$GLOBALS['TL_DCA']['tl_module']['fields']['tilastot_from_date'] = array(
	'label'                   => &$GLOBALS['TL_LANG']['tl_module']['tilastot_from_date'],
	'inputType'               => 'text',
	'eval'                    => array('rgxp' => 'datim', 'datepicker' => true, 'tl_class' => 'w50 wizard'),
	'sql'                     => "varchar(10) NOT NULL default ''"
);
$GLOBALS['TL_DCA']['tl_module']['fields']['tilastot_schedule_type'] = array(
	'label'                   => &$GLOBALS['TL_LANG']['tl_module']['tilastot_schedule_type'],
	'inputType'               => 'select',
	'options'				  => array('results_fixtures', 'results', 'fixtures'),
	'eval'                    => array('tl_class' => 'w50 wizard'),
	'sql'                     => "varchar(20) NOT NULL default ''"
);

$GLOBALS['TL_DCA']['tl_module']['fields']['tilastot_to_date'] = array(
	'label'                   => &$GLOBALS['TL_LANG']['tl_module']['tilastot_to_date'],
	'inputType'               => 'text',
	'eval'                    => array('rgxp' => 'datim', 'datepicker' => true, 'tl_class' => 'w50 wizard'),
	'sql'                     => "varchar(10) NOT NULL default ''"
);
$GLOBALS['TL_DCA']['tl_module']['fields']['tilastot_config_json'] = array(
	'label'                   => &$GLOBALS['TL_LANG']['tl_module']['tilastot_config_json'],
	'inputType'               => 'textarea',
	'reference'               => &$GLOBALS['TL_LANG']['tilastot_config_json'],
	'eval'                    => array('style' => 'height:60px', 'preserveTags' => true, 'rte' => 'ace|html', 'tl_class' => 'clr'),
	'sql'                     => "text NULL"
);
$GLOBALS['TL_DCA']['tl_module']['fields']['tilastot_partners_category'] = array(
	'label'                   => &$GLOBALS['TL_LANG']['tl_module']['tilastot_partners_category'],
	'inputType'               => 'checkbox',
	'options_callback'        => array('App\\Model\\Partners', 'getCategoryOptions'),
	'eval'                    => array('multiple' => true),
	'sql'                     => "text NULL"
);

$GLOBALS['TL_DCA']['tl_module']['fields']['tilastot_partners_branche'] = array(
	'label'                   => &$GLOBALS['TL_LANG']['tl_module']['tilastot_partners_branche'],
	'inputType'               => 'select',
	'options_callback'        => array('App\\Model\\Partners', 'getBrancheOptions'),
	'eval'                    => array('multiple' => true, 'chosen' => true, 'tl_class' => 'clr'),
	'sql'                     => "blob NULL"
);
$GLOBALS['TL_DCA']['tl_module']['fields']['tilastot_partner_filter'] = array(
	'label'                   => &$GLOBALS['TL_LANG']['tl_module']['tilastot_partner_filter'],
	'inputType'               => 'checkbox',
	'eval'                    => array('tl_class' => 'w50 m12'),
	'sql'                     => "char(1) NOT NULL default ''"
);
$GLOBALS['TL_DCA']['tl_module']['fields']['tilastot_partner_slider_link'] = array(
	'label'                   => &$GLOBALS['TL_LANG']['tl_module']['tilastot_partner_slider_link'],
	'inputType'               => 'checkbox',
	'eval'                    => array('tl_class' => 'w50 m12'),
	'sql'                     => "char(1) NOT NULL default ''"
);

$GLOBALS['TL_DCA']['tl_module']['palettes']['schedule_module'] = '{title_legend},name,headline,type;';
$GLOBALS['TL_DCA']['tl_module']['palettes']['schedule_module'] .= '{tilastot_legend},tilastot_my_team,tilastot_from_date,tilastot_to_date,tilastot_schedule_type;';
$GLOBALS['TL_DCA']['tl_module']['palettes']['schedule_module'] .= '{template_legend:hide},customTpl;{expert_legend:hide},cssID,space';

$GLOBALS['TL_DCA']['tl_module']['palettes']['schedule_playoffs_module'] = '{title_legend},name,headline,type;';
$GLOBALS['TL_DCA']['tl_module']['palettes']['schedule_playoffs_module'] .= '{tilastot_legend},tilastot_my_team,tilastot_from_date,tilastot_to_date,tilastot_schedule_type;';
$GLOBALS['TL_DCA']['tl_module']['palettes']['schedule_playoffs_module'] .= '{template_legend:hide},customTpl;{expert_legend:hide},cssID,space';

$GLOBALS['TL_DCA']['tl_module']['palettes']['roster_module'] = '{title_legend},name,headline,type;';
$GLOBALS['TL_DCA']['tl_module']['palettes']['roster_module'] .= '{holema_legend},tilastot_round,tilastot_my_team,tilastot_config_json;';
$GLOBALS['TL_DCA']['tl_module']['palettes']['roster_module'] .= '{template_legend:hide},customTpl;{expert_legend:hide},cssID,space';

$GLOBALS['TL_DCA']['tl_module']['palettes']['player_module'] = '{title_legend},name,type;';
$GLOBALS['TL_DCA']['tl_module']['palettes']['player_module'] .= '{template_legend:hide},customTpl;{expert_legend:hide},cssID,space';

$GLOBALS['TL_DCA']['tl_module']['palettes']['next_game_module'] = '{title_legend},name,type;';
$GLOBALS['TL_DCA']['tl_module']['palettes']['next_game_module'] .= '{tilastot_legend},tilastot_my_team;';
$GLOBALS['TL_DCA']['tl_module']['palettes']['next_game_module'] .= '{template_legend:hide},customTpl;{expert_legend:hide},cssID,space';

$GLOBALS['TL_DCA']['tl_module']['palettes']['standings_module'] = '{title_legend},name,headline,type;';
$GLOBALS['TL_DCA']['tl_module']['palettes']['standings_module'] .= '{tilastot_legend},tilastot_round,tilastot_table_rows,tilastot_my_team,tilastot_standings_columns;';
$GLOBALS['TL_DCA']['tl_module']['palettes']['standings_module'] .= '{template_legend:hide},customTpl;{expert_legend:hide},cssID,space';

$GLOBALS['TL_DCA']['tl_module']['palettes']['partners_module'] = '{title_legend},name,headline,type;';
$GLOBALS['TL_DCA']['tl_module']['palettes']['partners_module'] .= '{tilastot_legend},tilastot_partners_category;';
$GLOBALS['TL_DCA']['tl_module']['palettes']['partners_module'] .= '{template_legend:hide},customTpl;{expert_legend:hide},cssID,space';

$GLOBALS['TL_DCA']['tl_module']['palettes']['partner_list_module'] = '{title_legend},name,headline,type;';
$GLOBALS['TL_DCA']['tl_module']['palettes']['partner_list_module'] .= '{tilastot_legend},tilastot_partners_category,tilastot_partners_branche,tilastot_partner_filter;';
$GLOBALS['TL_DCA']['tl_module']['palettes']['partner_list_module'] .= '{redirect_legend},jumpTo;';
$GLOBALS['TL_DCA']['tl_module']['palettes']['partner_list_module'] .= '{template_legend:hide},customTpl;{expert_legend:hide},cssID';

$GLOBALS['TL_DCA']['tl_module']['palettes']['partner_slider_module'] = '{title_legend},name,headline,type;';
$GLOBALS['TL_DCA']['tl_module']['palettes']['partner_slider_module'] .= '{tilastot_legend},tilastot_partners_category,tilastot_partners_branche,tilastot_partner_slider_link;';
$GLOBALS['TL_DCA']['tl_module']['palettes']['partner_slider_module'] .= '{redirect_legend},jumpTo;';
$GLOBALS['TL_DCA']['tl_module']['palettes']['partner_slider_module'] .= '{template_legend:hide},customTpl;{expert_legend:hide},cssID';

$GLOBALS['TL_DCA']['tl_module']['palettes']['partner_reader_module'] = '{title_legend},name,headline,type;';
$GLOBALS['TL_DCA']['tl_module']['palettes']['partner_reader_module'] .= '{redirect_legend},jumpTo;';
$GLOBALS['TL_DCA']['tl_module']['palettes']['partner_reader_module'] .= '{template_legend:hide},customTpl;{expert_legend:hide},cssID';

$GLOBALS['TL_DCA']['tl_module']['palettes']['camps'] = '{title_legend},name,headline,type;';
$GLOBALS['TL_DCA']['tl_module']['palettes']['camps'] .= '{template_legend:hide},customTpl;{expert_legend:hide},cssID,space';

// Höchstgebote einer Auktion (siehe App\Controller\FrontendModule\AuctionModule)
$GLOBALS['TL_DCA']['tl_module']['palettes']['auction'] = '{title_legend},name,headline,type;{config_legend},form;';
$GLOBALS['TL_DCA']['tl_module']['palettes']['auction'] .= '{template_legend:hide},customTpl;{expert_legend:hide},cssID,space';

// Bestätigungstext des Formulars aus der URL (siehe App\Controller\FrontendModule\FormConfirmationModule)
$GLOBALS['TL_DCA']['tl_module']['palettes']['form_confirmation_module'] = '{title_legend},name,headline,type;';
$GLOBALS['TL_DCA']['tl_module']['palettes']['form_confirmation_module'] .= '{template_legend:hide},customTpl;{expert_legend:hide},cssID';

// Eisplan (Hallenbelegung aus woechentlich hochgeladenen PDFs)
$GLOBALS['TL_DCA']['tl_module']['fields']['iceplan_folder'] = array(
	'label'                   => &$GLOBALS['TL_LANG']['tl_module']['iceplan_folder'],
	'exclude'                 => true,
	'inputType'               => 'fileTree',
	'eval'                    => array('fieldType' => 'radio', 'files' => false, 'mandatory' => true, 'tl_class' => 'clr'),
	'sql'                     => "binary(16) NULL"
);
$GLOBALS['TL_DCA']['tl_module']['palettes']['ice_plan_module'] = '{title_legend},name,headline,type;{iceplan_legend},iceplan_folder;{template_legend:hide},customTpl;{protected_legend:hide},protected;{expert_legend:hide},guests,cssID';

// Podcast-Folgen aus einem RSS-Feed (siehe App\Controller\FrontendModule\PodcastModule)
foreach (array('podcastFeedUrl' => true, 'podcastSpotifyUrl' => false, 'podcastAppleUrl' => false, 'podcastAmazonUrl' => false) as $field => $mandatory) {
	$GLOBALS['TL_DCA']['tl_module']['fields'][$field] = array(
		'label'                   => &$GLOBALS['TL_LANG']['tl_module'][$field],
		'exclude'                 => true,
		'inputType'               => 'text',
		'eval'                    => array('mandatory' => $mandatory, 'rgxp' => 'url', 'decodeEntities' => true, 'maxlength' => 255, 'tl_class' => 'clr long'),
		'sql'                     => "varchar(255) NOT NULL default ''"
	);
}
$GLOBALS['TL_DCA']['tl_module']['palettes']['podcast_module'] = '{title_legend},name,headline,type;';
$GLOBALS['TL_DCA']['tl_module']['palettes']['podcast_module'] .= '{podcast_legend},podcastFeedUrl,podcastSpotifyUrl,podcastAppleUrl,podcastAmazonUrl;';
$GLOBALS['TL_DCA']['tl_module']['palettes']['podcast_module'] .= '{template_legend:hide},customTpl;{expert_legend:hide},cssID';
