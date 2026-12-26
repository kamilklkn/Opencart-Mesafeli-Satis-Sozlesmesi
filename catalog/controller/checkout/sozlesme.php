<?php
class ControllerCheckoutSozlesme extends Controller {
	/**
	 * Sözleşmeyi, tema başlığı ve altlığı olmadan tek başına döndürür (popup içinde açılır).
	 */
	public function index() {
		if (!$this->cart->hasProducts() && empty($this->session->data['vouchers'])) {
			$this->response->setOutput('<script type="text/javascript">location = ' . json_encode($this->url->link('checkout/cart')) . ';</script>');

			return;
		}

		$this->response->setOutput($this->render());
	}

	/**
	 * Event: catalog/view/checkout/payment_method/before
	 *
	 * Ödeme adımındaki onay metnini, paneldeki "Gösterim Şekli" ayarına göre değiştirir.
	 * text_agree boşsa mağazada onay kutusu kapalıdır, o durumda bir şey yapılmaz.
	 */
	public function paymentMethod(&$route, &$data) {
		$prefix = $this->isVersion3() ? 'module_sozlesme' : 'sozlesme';

		if (!$this->config->get($prefix . '_status') || empty($data['text_agree'])) {
			return;
		}

		$this->load->language('checkout/sozlesme');

		if ($this->config->get($prefix . '_display') == 'inline') {
			// Onay metni float edilmiş bir kutudadır, float kalırsa sözleşme mobilde ekrandan taşar
			$style = '<style>#collapse-payment-method .buttons .pull-right { float: none !important; text-align: right; }</style>';

			$data['text_agree'] = $style . '<div id="sozlesme" style="max-height:400px;margin-bottom:15px;overflow-y:auto;border:1px solid #ddd;text-align:left;">' . $this->render() . '</div>' . $this->language->get('text_sozlesme_inline');
		} else {
			$data['text_agree'] = sprintf($this->language->get('text_sozlesme_modal'), $this->url->link('checkout/sozlesme', '', true));
		}
	}

	private function render() {
		// Yinelenen ödeme açıklamaları sepet dil dosyasındadır
		$this->load->language('checkout/cart');
		$this->load->language('checkout/sozlesme');

		$data = array();

		$labels = array(
			'column_image',
			'column_name',
			'column_model',
			'column_quantity',
			'column_price',
			'column_total',
			'entry_name',
			'entry_company_number',
			'entry_owner',
			'entry_address',
			'entry_email',
			'entry_telephone',
			'entry_fax',
			'customer_name_surname',
			'customer_address',
			'customer_email',
			'customer_telephone',
			'customer_company',
			'customer_ip'
		);

		foreach ($labels as $label) {
			$data[$label] = $this->language->get($label);
		}

		// Satıcı
		$data['store_name'] = $this->config->get('config_name');
		$data['config_owner'] = $this->config->get('config_owner');
		$data['config_address'] = nl2br($this->config->get('config_address'));
		$data['config_email'] = $this->config->get('config_email');
		$data['config_telephone'] = $this->config->get('config_telephone');
		$data['config_fax'] = $this->config->get('config_fax');

		$prefix = $this->isVersion3() ? 'module_sozlesme' : 'sozlesme';

		$data['company_number'] = $this->config->get($prefix . '_company_number');
		$data['return_carrier'] = $this->config->get($prefix . '_return_carrier');

		// Alıcı
		$data = array_merge($data, $this->getCustomer());

		$payment_address = $this->getAddress('payment_address');
		$shipping_address = $this->getAddress('shipping_address');

		// Teslimat adresi henüz seçilmediyse ya da gerekmiyorsa fatura adresi kullanılır
		if (!$shipping_address['address_1']) {
			$shipping_address = $payment_address;
		}

		foreach ($payment_address as $key => $value) {
			$data['payment_' . $key] = $value;
		}

		foreach ($shipping_address as $key => $value) {
			$data['shipping_' . $key] = $value;
		}

		$data['ip'] = $this->getIp();
		$data['date'] = date('d/m/Y');

		// Sipariş
		$data['products'] = $this->getProducts();
		$data['vouchers'] = array();

		if (!empty($this->session->data['vouchers'])) {
			foreach ($this->session->data['vouchers'] as $voucher) {
				$data['vouchers'][] = array(
					'description' => $voucher['description'],
					'amount'      => $this->currency->format($voucher['amount'], $this->session->data['currency'])
				);
			}
		}

		$data['totals'] = $this->getTotals();

		return $this->load->view('checkout/sozlesme', $data);
	}

	private function getCustomer() {
		if ($this->customer->isLogged()) {
			return array(
				'firstname' => $this->customer->getFirstName(),
				'lastname'  => $this->customer->getLastName(),
				'email'     => $this->customer->getEmail(),
				'telephone' => $this->customer->getTelephone()
			);
		}

		$customer = array();

		foreach (array('firstname', 'lastname', 'email', 'telephone') as $key) {
			$customer[$key] = isset($this->session->data['guest'][$key]) ? $this->session->data['guest'][$key] : '';
		}

		return $customer;
	}

	/**
	 * Ödeme sırasında seçilen adres. Fatura adresi seçilmediyse üyenin varsayılan adresi.
	 */
	private function getAddress($type) {
		$address = isset($this->session->data[$type]) ? $this->session->data[$type] : array();

		if (empty($address['address_1']) && $this->customer->isLogged()) {
			$address_id = !empty($address['address_id']) ? $address['address_id'] : 0;

			if (!$address_id && $type == 'payment_address') {
				$address_id = $this->customer->getAddressId();
			}

			$this->load->model('account/address');

			$address = $this->model_account_address->getAddress($address_id);
		}

		$result = array();

		foreach (array('firstname', 'lastname', 'company', 'address_1', 'address_2', 'postcode', 'city', 'zone', 'country') as $key) {
			$result[$key] = isset($address[$key]) ? $address[$key] : '';
		}

		return $result;
	}

	private function getProducts() {
		$this->load->model('tool/image');
		$this->load->model('tool/upload');

		$theme = ($this->isVersion3() ? 'theme_' : '') . $this->config->get('config_theme');
		$width = $this->config->get($theme . '_image_cart_width') ? $this->config->get($theme . '_image_cart_width') : 47;
		$height = $this->config->get($theme . '_image_cart_height') ? $this->config->get($theme . '_image_cart_height') : 47;

		$products = array();

		foreach ($this->cart->getProducts() as $product) {
			$options = array();

			foreach ($product['option'] as $option) {
				$value = $option['value'];

				if ($option['type'] == 'file') {
					$upload_info = $this->model_tool_upload->getUploadByCode($option['value']);

					$value = $upload_info ? $upload_info['name'] : '';
				}

				$options[] = array(
					'name'  => $option['name'],
					'value' => $value
				);
			}

			$price = false;
			$total = false;

			if ($this->canSeePrices()) {
				$unit_price = $this->tax->calculate($product['price'], $product['tax_class_id'], $this->config->get('config_tax'));

				$price = $this->currency->format($unit_price, $this->session->data['currency']);
				$total = $this->currency->format($unit_price * $product['quantity'], $this->session->data['currency']);
			}

			$products[] = array(
				'thumb'     => $product['image'] ? $this->model_tool_image->resize($product['image'], $width, $height) : '',
				'name'      => $product['name'],
				'model'     => $product['model'],
				'option'    => $options,
				'recurring' => $product['recurring'] ? $this->getRecurringDescription($product) : '',
				'reward'    => $product['reward'] ? sprintf($this->language->get('text_points'), $product['reward']) : '',
				'quantity'  => $product['quantity'],
				'price'     => $price,
				'total'     => $total,
				'href'      => $this->url->link('product/product', 'product_id=' . $product['product_id'])
			);
		}

		return $products;
	}

	private function getRecurringDescription($product) {
		$recurring = $product['recurring'];

		$frequencies = array(
			'day'        => $this->language->get('text_day'),
			'week'       => $this->language->get('text_week'),
			'semi_month' => $this->language->get('text_semi_month'),
			'month'      => $this->language->get('text_month'),
			'year'       => $this->language->get('text_year')
		);

		$description = '';

		if ($recurring['trial']) {
			$trial_price = $this->currency->format($this->tax->calculate($recurring['trial_price'] * $product['quantity'], $product['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']);

			$description = sprintf($this->language->get('text_trial_description'), $trial_price, $recurring['trial_cycle'], $frequencies[$recurring['trial_frequency']], $recurring['trial_duration']) . ' ';
		}

		$price = $this->currency->format($this->tax->calculate($recurring['price'] * $product['quantity'], $product['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']);

		return $description . sprintf($this->language->get($recurring['duration'] ? 'text_payment_description' : 'text_payment_cancel'), $price, $recurring['cycle'], $frequencies[$recurring['frequency']], $recurring['duration']);
	}

	private function getTotals() {
		if (!$this->canSeePrices()) {
			return array();
		}

		$totals = array();
		$taxes = $this->cart->getTaxes();
		$total = 0;

		$total_data = array(
			'totals' => &$totals,
			'taxes'  => &$taxes,
			'total'  => &$total
		);

		if ($this->isVersion3()) {
			$this->load->model('setting/extension');

			$results = $this->model_setting_extension->getExtensions('total');
			$prefix = 'total_';
		} else {
			$this->load->model('extension/extension');

			$results = $this->model_extension_extension->getExtensions('total');
			$prefix = '';
		}

		$sort_order = array();

		foreach ($results as $key => $value) {
			$sort_order[$key] = $this->config->get($prefix . $value['code'] . '_sort_order');
		}

		array_multisort($sort_order, SORT_ASC, $results);

		foreach ($results as $result) {
			if ($this->config->get($prefix . $result['code'] . '_status')) {
				$this->load->model('extension/total/' . $result['code']);

				// Toplamlar bir dizi içinde verilir, böylece referans olarak geçerler
				$this->{'model_extension_total_' . $result['code']}->getTotal($total_data);
			}
		}

		$sort_order = array();

		foreach ($totals as $key => $value) {
			$sort_order[$key] = $value['sort_order'];
		}

		array_multisort($sort_order, SORT_ASC, $totals);

		$data = array();

		foreach ($totals as $value) {
			$data[] = array(
				'title' => $value['title'],
				'text'  => $this->currency->format($value['value'], $this->session->data['currency'])
			);
		}

		return $data;
	}

	private function getIp() {
		foreach (array('HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR') as $key) {
			if (!empty($this->request->server[$key])) {
				return $this->request->server[$key];
			}
		}

		return '';
	}

	private function canSeePrices() {
		return $this->customer->isLogged() || !$this->config->get('config_customer_price');
	}

	private function isVersion3() {
		return version_compare(VERSION, '3.0.0.0', '>=');
	}
}
