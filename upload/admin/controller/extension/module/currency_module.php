<?php
class ControllerExtensionModuleCurrencyModule extends Controller {
    private $event_code = 'currency_module';

    public function index() {
        $this->load->language('extension/module/currency_module');
        $this->document->setTitle($this->language->get('heading_title'));

        if ($this->request->server['REQUEST_METHOD'] == 'POST' && $this->validate()) {
            $this->load->model('setting/setting');
            $this->model_setting_setting->editSetting('module_currency_module', $this->request->post);
            $this->session->data['success'] = $this->language->get('text_success');
            $this->response->redirect($this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true));
        }

        $data['heading_title'] = $this->language->get('heading_title');
        $data['text_edit']     = $this->language->get('text_edit');
        $data['entry_status']  = $this->language->get('entry_status');
        $data['button_save']   = $this->language->get('button_save');
        $data['button_cancel'] = $this->language->get('button_cancel');

        $data['action'] = $this->url->link('extension/module/currency_module', 'user_token=' . $this->session->data['user_token'], true);
        $data['cancel'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module', true);

        $data['module_currency_module_status'] = isset($this->request->post['module_currency_module_status'])
            ? $this->request->post['module_currency_module_status']
            : $this->config->get('module_currency_module_status');

        $data['header']      = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer']      = $this->load->controller('common/footer');

        $this->response->setOutput($this->load->view('extension/module/currency_module', $data));
    }

    protected function validate() {
        return $this->user->hasPermission('modify', 'extension/module/currency_module');
    }

    public function install() {
        $this->load->model('extension/module/currency_module');
        $this->model_extension_module_currency_module->install();

        $this->load->model('setting/event');
        $this->model_setting_event->deleteEventByCode($this->event_code);

        $this->model_setting_event->addEvent($this->event_code, 'catalog/model/catalog/product/getProduct/after', 'extension/module/currency_module_event/getProductAfter');
        $this->model_setting_event->addEvent($this->event_code, 'catalog/model/extension/total/coupon/getCoupon/after', 'extension/module/currency_module_event/getCouponAfter');
        $this->model_setting_event->addEvent($this->event_code, 'catalog/model/catalog/product/getProductDiscounts/after', 'extension/module/currency_module_event/getProductDiscountsAfter');
        $this->model_setting_event->addEvent($this->event_code, 'admin/model/catalog/product/editProduct/after', 'extension/module/currency_module_event/editProductAfter');
        $this->model_setting_event->addEvent($this->event_code, 'admin/model/catalog/product/addProduct/after', 'extension/module/currency_module_event/addProductAfter');
        $this->model_setting_event->addEvent($this->event_code, 'admin/model/marketing/coupon/editCoupon/after', 'extension/module/currency_module_event/editCouponAfter');
        $this->model_setting_event->addEvent($this->event_code, 'admin/model/marketing/coupon/addCoupon/after', 'extension/module/currency_module_event/addCouponAfter');
    }

    public function uninstall() {
        // Таблицы НЕ удаляем (сохранность данных). Снимаем только события.
        $this->load->model('setting/event');
        $this->model_setting_event->deleteEventByCode($this->event_code);
    }
}
