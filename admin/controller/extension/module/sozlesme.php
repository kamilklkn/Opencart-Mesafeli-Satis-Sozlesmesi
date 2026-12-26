<?php
class ControllerExtensionModuleSozlesme extends Controller {
	private $error = array();

	public function index() {
		$this->load->language('extension/module/sozlesme');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('setting/setting');

		$prefix = $this->isVersion3() ? 'module_sozlesme' : 'sozlesme';

		if ($this->isVersion3()) {
			$token = 'user_token=' . $this->session->data['user_token'];
			$extension_route = 'marketplace/extension';
		} else {
			$token = 'token=' . $this->session->data['token'];
			$extension_route = 'extension/extension';
		}

		$cancel = $this->url->link($extension_route, $token . '&type=module', true);

		if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {
			$this->model_setting_setting->editSetting($prefix, $this->request->post);

			$this->session->data['success'] = $this->language->get('text_success');

			$this->response->redirect($cancel);
		}

		$labels = array(
			'heading_title',
			'text_edit',
			'text_enabled',
			'text_disabled',
			'text_modal',
			'text_inline',
			'entry_status',
			'entry_display',
			'entry_company_number',
			'entry_return_carrier',
			'help_status',
			'help_company_number',
			'help_return_carrier',
			'button_save',
			'button_cancel'
		);

		foreach ($labels as $label) {
			$data[$label] = $this->language->get($label);
		}

		$data['error_warning'] = isset($this->error['warning']) ? $this->error['warning'] : '';

		$data['breadcrumbs'] = array(
			array(
				'text' => $this->language->get('text_home'),
				'href' => $this->url->link('common/dashboard', $token, true)
			),
			array(
				'text' => $this->language->get('text_extension'),
				'href' => $cancel
			),
			array(
				'text' => $this->language->get('heading_title'),
				'href' => $this->url->link('extension/module/sozlesme', $token, true)
			)
		);

		$data['action'] = $this->url->link('extension/module/sozlesme', $token, true);
		$data['cancel'] = $cancel;
		$data['prefix'] = $prefix;

		foreach (array('status', 'display', 'company_number', 'return_carrier') as $key) {
			if (isset($this->request->post[$prefix . '_' . $key])) {
				$data[$key] = $this->request->post[$prefix . '_' . $key];
			} else {
				$data[$key] = $this->config->get($prefix . '_' . $key);
			}
		}

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/module/sozlesme', $data));
	}

	public function install() {
		$this->getEventModel()->addEvent('sozlesme', 'catalog/view/checkout/payment_method/before', 'checkout/sozlesme/paymentMethod');
	}

	public function uninstall() {
		$event = $this->getEventModel();

		if ($this->isVersion3()) {
			$event->deleteEventByCode('sozlesme');
		} else {
			$event->deleteEvent('sozlesme');
		}
	}

	protected function validate() {
		if (!$this->user->hasPermission('modify', 'extension/module/sozlesme')) {
			$this->error['warning'] = $this->language->get('error_permission');
		}

		return !$this->error;
	}

	private function getEventModel() {
		if ($this->isVersion3()) {
			$this->load->model('setting/event');

			return $this->model_setting_event;
		}

		$this->load->model('extension/event');

		return $this->model_extension_event;
	}

	private function isVersion3() {
		return version_compare(VERSION, '3.0.0.0', '>=');
	}
}
