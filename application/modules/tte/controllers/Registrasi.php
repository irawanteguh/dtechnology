<?php
	defined('BASEPATH') OR exit('No direct script access allowed');
    date_default_timezone_set('Asia/Jakarta');
    require FCPATH . 'vendor/autoload.php';

    include FCPATH."assets/vendors/phpqrcode/qrlib.php";

	class Registrasi extends CI_Controller {

        public $tilakaplus;

		public function __construct(){
            parent:: __construct();
            rootsystem::system();
            $this->load->model("Modelregistrasi","md");
            $this->load->library('TilakaPlus');
        }

        private function tilakaReady($extra = null){
            $required = ['TILAKA_BASE_URL', 'CLIENT_ID_TILAKA', 'CLIENT_SECRET_TILAKA'];
            if ($extra !== null) {
                $required[] = $extra;
            }

            foreach ($required as $key) {
                if (!defined($key) || trim((string) constant($key)) === '') {
                    return false;
                }
            }
            return true;
        }

        private function requireTilaka($extra = null){
            if ($this->tilakaReady($extra)) {
                return true;
            }
            $this->output->set_status_header(503)->set_content_type('application/json')->set_output(json_encode([
                'responCode' => '01',
                'responHead' => 'error',
                'responDesc' => 'Konfigurasi Tilaka organisasi belum lengkap.'
            ]));
            return false;
        }

		public function index(){
            $data = $this->loadcombobox();

            $full_url   = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http");
            $full_url  .= "://".$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'];
            $has_query  = parse_url($full_url, PHP_URL_QUERY);

            if (!empty($has_query)) {
                $datacallback['org_id']      = $_SESSION['orgid'];
                $datacallback['callback_id'] = generateuuid();
                $datacallback['url']         = $full_url;
                $datacallback['created_by']  = $_SESSION['userid'];

                $this->md->insertcallback($datacallback);
            }

            $data['tilakaReady'] = $this->tilakaReady();
            if (!$data['tilakaReady']) {
                $this->template->load("template/template-sidebar","v_registrasi",$data);
                return;
            }

            if(isset($_GET['request_id']) && isset($_GET['register_id']) && isset($_GET['reason_code']) && isset($_GET['status'])){
                
                if(($_GET['reason_code'] === "0" || $_GET['reason_code'] === "2") && $_GET['status']==="S"){ // reason code 0 : Sukses KYC, status S : Sukses
                    $body['register_id']=$_GET['register_id'];
                    $responsecheckregistrasiuser = TilakaPlus::checkregistrasiuser(json_encode($body));

                    if($responsecheckregistrasiuser['success']){
                        if(($responsecheckregistrasiuser['data']['status']==="S" && $responsecheckregistrasiuser['data']['reason_code']==="0") || ($responsecheckregistrasiuser['data']['status']==="F" && $responsecheckregistrasiuser['data']['reason_code']==="2")){ // reason code 0 : Sukses KYC, status S : Sukses
                            
                            
                            $body['user_identifier']=$responsecheckregistrasiuser['data']['tilaka_name'];
                            $responsecheckcertificateuser = TilakaPlus::checkcertificateuser(json_encode($body));

                            if($responsecheckcertificateuser['success']){
                                $datasimpan['USER_IDENTIFIER']  = $responsecheckregistrasiuser['data']['tilaka_name'];
                                $datasimpan['CERTIFICATE']      = $responsecheckcertificateuser['status'];
                                $datasimpan['CERTIFICATE_INFO'] = $responsecheckcertificateuser['message']['info'];
                                $datasimpan['REVOKE_ID']        = null;
                                $datasimpan['ISSUE_ID']         = null;

                                $this->md->updatedataregister($datasimpan,$_GET['register_id']);
                                redirect("tte/registrasi",$data);
                            }
                        }
                    }
                }

                if(($_GET['reason_code'] === "1" || $_GET['reason_code'] === "undefined") && $_GET['status']==="S"){
                    $body['register_id']=$_GET['register_id'];
                    $responsecheckregistrasiuser = TilakaPlus::checkregistrasiuser(json_encode($body));

                    if($responsecheckregistrasiuser['data']['status']==="F" && $responsecheckregistrasiuser['data']['reason_code']==="1" && $responsecheckregistrasiuser['data']['manual_registration_status']==="F"){
                        $datasimpan['REGISTER_ID']    = null;
                        $datasimpan['IMAGE_IDENTITY'] = "N";
                        $this->md->updatedataregister($datasimpan,$_GET['register_id']);
                        redirect("tte/registrasi",$data);
                    }

                    if($responsecheckregistrasiuser['data']['status']==="F" && $responsecheckregistrasiuser['data']['reason_code']==="1" && ($responsecheckregistrasiuser['data']['manual_registration_status']==="S" || $responsecheckregistrasiuser['data']['manual_registration_status']==="V")){
                        $body['user_identifier']=$responsecheckregistrasiuser['data']['tilaka_name'];
                        $responsecheckcertificateuser = TilakaPlus::checkcertificateuser(json_encode($body));
                            
                        if($responsecheckcertificateuser['success']){
                            if($responsecheckcertificateuser['status']===1){
                                $datasimpan['USER_IDENTIFIER']  = $responsecheckregistrasiuser['data']['tilaka_name'];
                                $datasimpan['CERTIFICATE']      = $responsecheckcertificateuser['status'];
                                $datasimpan['CERTIFICATE_INFO'] = $responsecheckcertificateuser['message']['info'];
                                $this->md->updatedataregister($datasimpan,$_GET['register_id']);
                                redirect("tte/registrasi",$data);
                            }else{
                                if($responsecheckcertificateuser['status']===3){
                                    $datasimpan['USER_IDENTIFIER']  = $responsecheckregistrasiuser['data']['tilaka_name'];
                                    $datasimpan['CERTIFICATE']      = $responsecheckcertificateuser['status'];
                                    $datasimpan['CERTIFICATE_INFO'] = $responsecheckcertificateuser['message']['info'];
                                    $datasimpan['START_ACTIVE']     = DateTime::createFromFormat('Y-m-d H:i:s', $responsecheckcertificateuser['data'][0]['start_active_date'])->format('Y-m-d H:i:s');
                                    $datasimpan['EXPIRED_DATE']     = DateTime::createFromFormat('Y-m-d H:i:s', $responsecheckcertificateuser['data'][0]['expiry_date'])->format('Y-m-d H:i:s');
                                    $datasimpan['REVOKE_ID']        = null;
                                    $datasimpan['ISSUE_ID']         = null;
                                    $this->md->updatedataregister($datasimpan,$_GET['register_id']);
                                    redirect("tte/registrasi",$data);
                                }
                            }
                            
                        }
                    }
                }

                if($_GET['reason_code'] === "3" && $_GET['status']==="F"){ // reason code 3 : Request Id Expired, status F : Fail dukcapil (ada data yang tidak sesuai, misal nik tidak ditemukan pada database dukcapil
                    $datasimpan['IMAGE_IDENTITY']  = "N";
                    $datasimpan['REASON_CODE']     = $_GET['reason_code'];
                    $datasimpan['USER_IDENTIFIER'] = null;
                    $datasimpan['REGISTER_ID']     = null;
                    $datasimpan['REVOKE_ID']       = null;
                    $datasimpan['ISSUE_ID']        = null;
                    
                    $this->md->updatedataregister($datasimpan,$_GET['register_id']);
                    redirect("tte/registrasi",$data);
                }

            }else{
                if(isset($_GET['request_id']) && isset($_GET['tilaka_name']) && isset($_GET['tilaka-name']) && isset($_GET['request-id'])){
                    $body['user_identifier']=$_GET['tilaka_name'];
                    $responsecheckcertificateuser = TilakaPlus::checkcertificateuser(json_encode($body));

                    if($responsecheckcertificateuser['success']){
                        if($responsecheckcertificateuser['status']===3){
                            $datasimpan['CERTIFICATE']      = $responsecheckcertificateuser['status'];
                            $datasimpan['CERTIFICATE_INFO'] = $responsecheckcertificateuser['message']['info'];
                            $datasimpan['START_ACTIVE']     = DateTime::createFromFormat('Y-m-d H:i:s', $responsecheckcertificateuser['data'][0]['start_active_date'])->format('Y-m-d H:i:s');
                            $datasimpan['EXPIRED_DATE']     = DateTime::createFromFormat('Y-m-d H:i:s', $responsecheckcertificateuser['data'][0]['expiry_date'])->format('Y-m-d H:i:s');
                            $datasimpan['REVOKE_ID']        = null;
                            $datasimpan['ISSUE_ID']         = null;
                            $this->md->updatedataregister($datasimpan,$_GET['request_id']);
                            redirect("tte/registrasi",$data);
                        }
                    }else{
                        $body['register_id']=$_GET['request_id'];
                        $responsecheckregistrasiuser = TilakaPlus::checkregistrasiuser(json_encode($body));
                        if($responsecheckregistrasiuser['data']['status']==="F" && $responsecheckregistrasiuser['data']['reason_code']==="3"){ // reason code 3 : Request Id Expired, status F : Fail dukcapil (ada data yang tidak sesuai, misal nik tidak ditemukan pada database dukcapil
                            $datasimpan['IMAGE_IDENTITY']  = "N";
                            $datasimpan['REASON_CODE']     = $_GET['reason_code'];
                            $datasimpan['USER_IDENTIFIER'] = null;
                            $datasimpan['REGISTER_ID']     = null;
                            $datasimpan['REVOKE_ID']       = null;
                            $datasimpan['ISSUE_ID']        = null;
                            
                            $this->md->updatedataregister($datasimpan,$_GET['request_id']);
                            redirect("tte/registrasi",$data);
                        }
                    }
                }else{
                    if(isset($_GET['revoke_id']) && isset($_GET['status'])){ // Proses Revoke

                        if($_GET['status'] === "Berhasil"){
                            $result   = $this->md->checkrevokeid($_SESSION['orgid'],$_GET['revoke_id']);

                            $body['user_identifier']=$result->USER_IDENTIFIER;
                            $response = TilakaPlus::checkcertificateuser(json_encode($body));

                            if($response['success']){
                                if($response['status']===3){
                                    $datasimpan['REVOKE_ID']        = null;
                                    $datasimpan['ISSUE_ID']         = null;
                                    $datasimpan['START_ACTIVE'] = DateTime::createFromFormat('Y-m-d H:i:s', $response['data'][0]['start_active_date'])->format('Y-m-d H:i:s');
                                    $datasimpan['EXPIRED_DATE'] = DateTime::createFromFormat('Y-m-d H:i:s', $response['data'][0]['expiry_date'])->format('Y-m-d H:i:s');
                                }
                                $datasimpan['CERTIFICATE']      = $response['status'];
                                $datasimpan['CERTIFICATE_INFO'] = $response['data'][0]['status'];

                                $this->md->updatedatarevokeid($datasimpan,$_GET['revoke_id']);
                                redirect("tte/registrasi",$data);
                            }
                        }

                        if($_GET['status'] === "Gagal"){
                            $datasimpan['REVOKE_ID']=null;
                            $this->md->updatedatarevokeid($datasimpan,$_GET['revoke_id']);
                            redirect("tte/registrasi",$data);
                        }

                    }else{
                        // Proses Re Enroll
                        // - Reason Code 0 → Sukses KYC
                        // - Reason Code 1 → Gagal dukcapil (ada data yang tidak sesuai, misal nik tidak ditemukan pada database dukcapil)
                        // - Reason Code 2 → Liveness Gagal
                        // - Reason Code 3 → RegisterId expired

                        if(isset($_GET['issue_id']) && isset($_GET['status']) && isset($_GET['reason_code'])){

                            if($_GET['status'] === "Selesai" && $_GET['reason_code'] === "0"){ 
                                $result   = $this->md->checkissueid($_SESSION['orgid'],$_GET['issue_id']);

                                $body['user_identifier']=$result->USER_IDENTIFIER;
                                $response = TilakaPlus::checkcertificateuser(json_encode($body));

                                if($response['success']){

                                    if($response['status']===1){
                                        $datasimpan['REVOKE_ID']        =null;
                                        $datasimpan['ISSUE_ID']         =null;
                                        $datasimpan['CERTIFICATE']      = $response['status'];
                                        $datasimpan['CERTIFICATE_INFO'] = $response['message']['info'];
                                        $datasimpan['REASON_CODE']      =null;

                                        $this->md->updatedatauseridentifier($datasimpan,$result->USER_IDENTIFIER);
                                        redirect("tte/registrasi",$data);
                                    }

                                    if($response['status']===3){
                                        if($response['message']['info']==="Aktif"){
                                            $datasimpan['REVOKE_ID']        =null;
                                            $datasimpan['ISSUE_ID']         =null;
                                            $datasimpan['START_ACTIVE']     = DateTime::createFromFormat('Y-m-d H:i:s', $response['data'][0]['start_active_date'])->format('Y-m-d H:i:s');
                                            $datasimpan['EXPIRED_DATE']     = DateTime::createFromFormat('Y-m-d H:i:s', $response['data'][0]['expiry_date'])->format('Y-m-d H:i:s');
                                            $datasimpan['CERTIFICATE']      = $response['status'];
                                            $datasimpan['CERTIFICATE_INFO'] = $response['message']['info'];
                                            $datasimpan['REASON_CODE']      =null;

                                            $this->md->updatedatauseridentifier($datasimpan,$result->USER_IDENTIFIER);
                                            redirect("tte/registrasi",$data);
                                        }
                                    }
                                }
                            }

                            if($_GET['status'] === "Selesai" && $_GET['reason_code'] === "1"){ 
                                $result   = $this->md->checkissueid($_SESSION['orgid'],$_GET['issue_id']);

                                $body['user_identifier']=$result->USER_IDENTIFIER;
                                $response = TilakaPlus::checkcertificateuser(json_encode($body));

                                if($response['success']){                                    
                                    $datasimpan['CERTIFICATE']      = $response['status'];
                                    $datasimpan['CERTIFICATE_INFO'] = $response['message']['info'];
                                    $datasimpan['REASON_CODE']      = $_GET['reason_code'];
                                    $datasimpan['ISSUE_ID']         = $_GET['issue_id'];
                                    
                                    $this->md->updatedatauseridentifier($datasimpan,$result->USER_IDENTIFIER);
                                    redirect("tte/registrasi",$data);
                                }
                            }

                            if($_GET['status'] === "Selesai" && $_GET['reason_code'] === "2"){ 
                                $result   = $this->md->checkissueid($_SESSION['orgid'],$_GET['issue_id']);

                                $body['user_identifier']=$result->USER_IDENTIFIER;
                                $response = TilakaPlus::checkcertificateuser(json_encode($body));

                                if($response['success']){                                    
                                    $datasimpan['CERTIFICATE']      = $response['status'];
                                    $datasimpan['CERTIFICATE_INFO'] = $response['message']['info'];
                                    $datasimpan['REASON_CODE']      = $_GET['reason_code'];
                                    $datasimpan['ISSUE_ID']         = $_GET['issue_id'];
                                    
                                    $this->md->updatedatauseridentifier($datasimpan,$result->USER_IDENTIFIER);
                                    redirect("tte/registrasi",$data);
                                }
                            }

                            if($_GET['status'] === "Selesai" && $_GET['reason_code'] === "3"){ 
                                $result   = $this->md->checkissueid($_SESSION['orgid'],$_GET['issue_id']);

                                $body['user_identifier']=$result->USER_IDENTIFIER;
                                $response = TilakaPlus::checkcertificateuser(json_encode($body));

                                if($response['success']){                                    
                                    $datasimpan['CERTIFICATE']      = $response['status'];
                                    $datasimpan['CERTIFICATE_INFO'] = $response['message']['info'];
                                    $datasimpan['REASON_CODE']      = $_GET['reason_code'];
                                    $datasimpan['ISSUE_ID']         = $_GET['issue_id'];
                                    
                                    $this->md->updatedatauseridentifier($datasimpan,$result->USER_IDENTIFIER);
                                    redirect("tte/registrasi",$data);
                                }
                            }

                        }else{
                            if(isset($_GET['request_id']) && isset($_GET['tilaka_name'])){
                                $body['user_identifier']=$_GET['tilaka_name'];
                                $responsecheckcertificateuser = TilakaPlus::checkcertificateuser(json_encode($body));

                                if($responsecheckcertificateuser['success']){
                                    $datasimpan['USER_IDENTIFIER']  = $_GET['tilaka_name'];
                                    $datasimpan['CERTIFICATE']      = $responsecheckcertificateuser['status'];
                                    $datasimpan['CERTIFICATE_INFO'] = $responsecheckcertificateuser['message']['info'];
                                    $datasimpan['REVOKE_ID']        = null;
                                    $datasimpan['ISSUE_ID']         = null;

                                    $this->md->updatedataregister($datasimpan,$_GET['request_id']);
                                    redirect("tte/registrasi",$data);
                                }
                            }else{
                                if(isset($_GET['tilaka_name'])){
                                    redirect("tte/registrasi",$data);
                                }else{
                                    if(isset($_GET['user_identifier']) && isset($_GET['request_id']) && isset($_GET['register_id']) && isset($_GET['status'])){
                                        $datasimpan['QUICK_SIGN']     = "Y";
                                        $datasimpan['QUICKSIGN_DATE'] = date('Y-m-d H:i:s');

                                        $this->md->updatedataregister($datasimpan,$_GET['register_id']);
                                        redirect("tte/registrasi",$data);
                                    }else{
                                        $this->template->load("template/template-sidebar","v_registrasi",$data);
                                    }
                                }
                            }
                        }
                    }
                }
            }
            
		}

        public function loadcombobox(){
            $resultalasanrevoke = $this->md->alasanrevoke();

            $revoke="";
            foreach($resultalasanrevoke as $a ){
                $revoke.="<option value='".$a->keterangan."'>".$a->keterangan."</option>";
            }

            $data['revoke'] = $revoke;
            return $data;
		}

        public function datakaryawan(){
			$search = $this->input->post("search");
            $result = $this->md->datakaryawan($_SESSION['orgid'],$search);
            
			if(!empty($result)){
                $json["responCode"]="00";
                $json["responHead"]="success";
                $json["responDesc"]="Data Di Temukan";
				$json['responResult']=$result;
            }else{
                $json["responCode"]="01";
                $json["responHead"]="info";
                $json["responDesc"]="Data Tidak Di Temukan";
            }

            echo json_encode($json);
        }

        public function uploadktp(){
            $userid = $_GET['userid'];

            $config['upload_path']   = './assets/ktp/';
            $config['allowed_types'] = 'jpeg';
            $config['file_name']     = $userid;
            $config['overwrite']     = TRUE;

            $this->load->library('upload', $config);

            if (!$this->upload->do_upload('file')) {
                $error = array('error' => $this->upload->display_errors());

                log_message('error', 'File upload error: ' . implode(' ', $error));
                echo json_encode($error);
            } else {
                $upload_data = $this->upload->data();
                $dataupdate = array('IMAGE_IDENTITY' => "Y");

                $this->md->updatedatauser($dataupdate, $userid);

                echo "Upload Success";
            }

        }

        public function edituser(){
            $userid       = $this->input->post("userid-edit");
            $nikrs        = $this->input->post("nikrs-edit");
            $namakaryawan = $this->input->post("namakaryawan-edit");
            $namaktp      = $this->input->post("namaktp-edit");
            $noktp        = $this->input->post("noktp-edit");
            $email        = $this->input->post("email-edit");

            $uploads = [
                'avatar' => [
                    'path'  => './assets/images/avatars/',
                    'field' => 'image_profile',
                    'label' => 'Avatar'
                ],
                'ktp-edit' => [
                    'path'  => './assets/ktp/',
                    'field' => 'IMAGE_IDENTITY',
                    'label' => 'KTP'
                ]
            ];

            $dataupdate = [];
            $errors = [];

            $this->load->library('upload');

            foreach($uploads as $input => $cfg){
                if(!empty($_FILES[$input]['name'])){
                    // Validasi isi gambar dan normalisasi sebelum pemeriksaan MIME upload.
                    if ($_FILES[$input]['error'] === UPLOAD_ERR_OK && is_uploaded_file($_FILES[$input]['tmp_name'])) {
                        $imageInfo = @getimagesize($_FILES[$input]['tmp_name']);
                        $extension = strtolower(pathinfo($_FILES[$input]['name'], PATHINFO_EXTENSION));
                        if (!in_array($extension, ['jpeg', 'jpg', 'png'], true) || !$imageInfo || !in_array($imageInfo[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
                            $errors[] = $cfg['label'].": Gunakan gambar JPEG atau PNG yang valid.";
                            continue;
                        }
                        $source = $imageInfo[2] === IMAGETYPE_JPEG
                            ? @imagecreatefromjpeg($_FILES[$input]['tmp_name'])
                            : @imagecreatefrompng($_FILES[$input]['tmp_name']);
                        if (!$source) {
                            $errors[] = $cfg['label'].": Gambar tidak dapat dibaca.";
                            continue;
                        }
                        $normalized = imagecreatetruecolor(imagesx($source), imagesy($source));
                        imagefill($normalized, 0, 0, imagecolorallocate($normalized, 255, 255, 255));
                        imagecopy($normalized, $source, 0, 0, 0, 0, imagesx($source), imagesy($source));
                        $saved = imagejpeg($normalized, $_FILES[$input]['tmp_name'], 95);
                        imagedestroy($source);
                        imagedestroy($normalized);
                        if (!$saved) {
                            $errors[] = $cfg['label'].": Gagal memproses gambar.";
                            continue;
                        }
                        $_FILES[$input]['name'] = pathinfo($_FILES[$input]['name'], PATHINFO_FILENAME).'.jpeg';
                        $_FILES[$input]['type'] = 'image/jpeg';
                        $_FILES[$input]['size'] = filesize($_FILES[$input]['tmp_name']);
                    }
                    $config['upload_path']      = $cfg['path'];
                    $config['allowed_types']    = 'jpeg';
                    $config['file_ext_tolower'] = true;
                    $config['file_name']        = $userid;
                    $config['overwrite']        = true;

                    $this->upload->initialize($config);

                    if(!$this->upload->do_upload($input)){
                        $dataupdate[$cfg['field']] = "N";
                        $errors[] = $cfg['label'].": ".strip_tags($this->upload->display_errors());
                        log_message('error', $cfg['label'].' upload error: '.strip_tags($this->upload->display_errors()));
                    } else {
                        $uploadData = $this->upload->data();
                        $full_path = $uploadData['full_path'];

                        $ext = strtolower(pathinfo($uploadData['file_name'], PATHINFO_EXTENSION));
                        if($ext !== 'jpeg'){
                            unlink($full_path);
                            $dataupdate[$cfg['field']] = "N";
                            $errors[] = $cfg['label'].": Hanya file .jpeg yang diizinkan!";
                            continue;
                        }

                        // Konversi ke RGB 8-bit
                        $image = @imagecreatefromjpeg($full_path);
                        if(!$image) $image = @imagecreatefrompng($full_path);

                        if($image){
                            $rgb_image = imagecreatetruecolor(imagesx($image), imagesy($image));
                            imagecopy($rgb_image, $image, 0,0,0,0, imagesx($image), imagesy($image));
                            imagejpeg($rgb_image, $full_path, 95);
                            imagedestroy($image);
                            imagedestroy($rgb_image);
                            $dataupdate[$cfg['field']] = "Y";
                        } else {
                            unlink($full_path);
                            $dataupdate[$cfg['field']] = "N";
                            $errors[] = $cfg['label'].": File tidak valid atau rusak. Pastikan format JPEG RGB 8bit.";
                        }
                    }
                }
            }

            // --- UPDATE DATA LAINNYA ---
            $dataupdate['NIK']           = $nikrs;
            $dataupdate['NAME']          = $namakaryawan;
            $dataupdate['NAME_IDENTITY'] = $namaktp;
            $dataupdate['EMAIL']         = $email;
            $dataupdate['IDENTITY_NO']   = $noktp;

            $resultcheckemail = $this->md->checkemail($_SESSION['orgid'],$userid,$email);
            $resultchecknik   = $this->md->checknik($_SESSION['orgid'],$userid,$noktp);

            if(!empty($resultcheckemail)){
                $errors[] = "Email is already in use";
            }
            if(!empty($resultchecknik)){
                $errors[] = "Identity No is already in use";
            }

            // --- BUILD RESPONSE ---
            if(!empty($errors)){
                $json['responCode'] = "01";
                $json['responHead'] = "info";
                $json['responDesc'] = implode(" | ", $errors);
            } elseif($this->md->updatedatauserid($dataupdate,$userid)){
                $json['responCode'] = "00";
                $json['responHead'] = "success";
                $json['responDesc'] = "Data Updated Successfully";
            } else {
                $json['responCode'] = "01";
                $json['responHead'] = "info";
                $json['responDesc'] = "Data failed to update";
            }

            echo json_encode($json);
        }

        public function adduser(){
            $userid       = generateuuid();
            $nikrs        = $this->input->post("nikrs-add");
            $namakaryawan = $this->input->post("namakaryawan-add");
            $namaktp      = $this->input->post("namaktp-add");
            $noktp        = $this->input->post("noktp-add");
            $email        = $this->input->post("email-add");
            $file         = (object)@$_FILES['avataradd'];

            $config['upload_path']      = './assets/images/avatars/';
			$config['allowed_types']    = 'jpeg';
			$config['file_ext_tolower'] = TRUE;
			$config['file_name']        = $userid;
			$config['overwrite']        = TRUE;

            $this->load->library('upload', $config);

            if (!$this->upload->do_upload('avataradd')){
                $datainsert['IMAGE_PROFILE'] = "N";
                $error_message = strip_tags($this->upload->display_errors());
				log_message('error', 'File upload error: ' . $error_message);

				$json['responDesc'] = $error_message;
            }else{
                $uploadData = $this->upload->data();
				$full_path = $uploadData['full_path'];

				// validasi ulang: pastikan benar-benar .jpeg
				$ext = strtolower(pathinfo($uploadData['file_name'], PATHINFO_EXTENSION));
				if ($ext !== 'jpeg') {
					unlink($full_path);
					$json['responDesc'] = "Hanya file .jpeg yang diizinkan!";
					echo json_encode($json);
					return;
				}

				// === Konversi agar pasti RGB 8-bit (hindari RGBA / CMYK) ===
				$image = @imagecreatefromjpeg($full_path);
				if (!$image) {
					// coba buka sebagai PNG (kalau user rename .png ke .jpeg)
					$image = @imagecreatefrompng($full_path);
				}

				if ($image) {
					// Buat image baru dalam mode RGB 8-bit
					$rgb_image = imagecreatetruecolor(imagesx($image), imagesy($image));

					// Salin tanpa alpha channel
					imagecopy($rgb_image, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));

					// Simpan ulang sebagai .jpeg murni (pastikan 8bit RGB)
					imagejpeg($rgb_image, $full_path, 95);

					imagedestroy($image);
					imagedestroy($rgb_image);
				} else {
					// kalau tetap gagal, hapus file
					unlink($full_path);
					$json['responDesc'] = "File tidak valid atau rusak. Pastikan format JPEG RGB 8bit.";
					echo json_encode($json);
					return;
				}

				// update ke database
				$datainsert['image_profile'] = "Y";
            }

            $datainsert['group_id']      = $_SESSION['groupid'];
            $datainsert['org_id']        = $_SESSION['orgid'];
            $datainsert['user_id']       = $userid;
            $datainsert['username']      = $nikrs;
            $datainsert['NIK']           = $nikrs;
            $datainsert['NAME']          = $namakaryawan;
            $datainsert['NAME_IDENTITY'] = $namaktp;
            $datainsert['EMAIL']         = $email;
            $datainsert['IDENTITY_NO']   = $noktp;

            $resultcheckemail = $this->md->checkemail($userid,$email);
            $resultchecknik   = $this->md->checknik($userid,$noktp);

            if(empty($resultcheckemail)){
                if(empty($resultchecknik)){
                    if($this->md->insertuser($datainsert)){
                        $json['responCode']="00";
                        $json['responHead']="success";
                        $json['responDesc']="Data Updated Successfully";
                    }else{
                        $json['responCode']="01";
                        $json['responHead']="info";
                        $json['responDesc']="Data failed to update";
                    }
                }else{
                    $json['responCode'] = "01";
                    $json['responHead'] = "info";
                    $json['responDesc'] = "Identity No is already in use";
                }
            }else{
                $json['responCode'] = "01";
                $json['responHead'] = "info";
                $json['responDesc'] = "Email is already in use";
            }
            

            echo json_encode($json);
        }

        public function checkregistrationid(){
            if ($this->input->method() !== 'post') {
                show_error('Metode tidak diizinkan.', 405);
                return;
            }
            $userid = $this->input->post('userid');
            $json = ['responCode' => '01', 'responHead' => 'info', 'responDesc' => 'Data registrasi tidak ditemukan.'];
            if (is_string($userid) && preg_match('/^[a-zA-Z0-9_-]+$/D', $userid)) {
                $orgid = $this->session->userdata('orgid');
                $user = $this->md->dataregistrasi($orgid, $userid);
                if ($user && $user->REGISTER_ID && $user->CERTIFICATE === null) {
                    $id = $this->md->registrationRequestId($orgid, $user->REGISTER_ID);
                    if (!$id) {
                        $json['responDesc'] = 'Registration ID tidak ditemukan pada log registrasi yang berhasil.';
                    } elseif ($this->md->updateRegistrationId($orgid, $userid, $user->REGISTER_ID, $id)) {
                        $json = ['responCode' => '00', 'responHead' => 'success', 'responDesc' => 'Registration ID berhasil diperbarui. Silakan lanjutkan Liveness.'];
                    } else {
                        $json['responDesc'] = 'Registration ID gagal diperbarui.';
                    }
                }
            }
            $this->output->set_content_type('application/json')->set_output(json_encode($json));
        }

        public function registrasiuser(){
            if (!$this->requireTilaka('CERTIFICATE')) return;
            $userid   = $this->input->post("userid-registrasi");
            $result   = $this->md->dataregistrasi($_SESSION['orgid'],$userid);
            $ktp_path = FCPATH."/assets/ktp/".$userid.".jpeg";
            
            if(file_exists($ktp_path)){
                $consent_timestamp = date("Y-m-d H:i:s");
                $consent_text      = "Syarat dan Ketentuan Sebagaimana Yang Telah Di Atur Oleh ".$_SESSION['hospitalname'];
                $version           = "TNT – v.1.0.1";
                $expireddate       = date("Y-m-d", strtotime("+3 days"))." 23:59";
                // $expireddate       = date("Y-m-d H:i", strtotime("+3 minutes"));

                $datahash    = CLIENT_ID_TILAKA.$consent_text.$version.$consent_timestamp;
                $hash        = hash_hmac('sha256', $datahash, CLIENT_SECRET_TILAKA);
                $ktp_data    = file_get_contents($ktp_path);
                $ktp_encoded = base64_encode($ktp_data);
    
                $responseuuid = TilakaPlus::uuid(CERTIFICATE,urlencode($result->NAME_IDENTITY),$result->EMAIL);

                if($responseuuid){
                    if(isset($responseuuid['error'])){
                        $json["responCode"]   = "01";
                        $json["responHead"]   = "error";
                        $json["responDesc"]   = $responseuuid['error_description'];
                    }else{
                        if($responseuuid['success']){
                            $body['registration_id']   = $responseuuid['data'][0];
                            $body['email']             = $result->EMAIL;
                            $body['name']              = $result->NAME_IDENTITY;
                            $body['company_name']      = $_SESSION['hospitalname'];
                            $body['date_expire']       = $expireddate;
                            $body['nik']               = $result->IDENTITY_NO;
                            $body['photo_ktp']         = "data:image/jpeg;base64,".$ktp_encoded;
                            $body['consent_text']      = $consent_text;
                            $body['is_approved']       = true;
                            $body['version']           = $version;
                            $body['hash_consent']      = $hash;
                            $body['consent_timestamp'] = $consent_timestamp;
        
                            $response = TilakaPlus::registerkyc(json_encode($body));
        
                            if($response['success']){
                                $data['REGISTER_ID']      = $response['data'][0];
                                $data['CERTIFICATE']      = null;
                                $data['CERTIFICATE_INFO'] = null;
                                $data['REVOKE_ID']        = null;
                                $data['ISSUE_ID']         = null;
                                $data['REASON_CODE']      = null;

                                if($this->md->updatedatauserid($data,$userid)){
                                    unlink($ktp_path);
                                }
                            }
                
                            $json["responCode"]   = "00";
                            $json["responHead"]   = "success";
                            $json["responDesc"]   = "success";
                            $json['responResult'] = $response;
                        }else{
                            $json["responCode"]   = "01";
                            $json["responHead"]   = "error";
                            $json["responDesc"]   = $responseuuid['message'];
                            $json['responResult'] = $responseuuid;
                        }
                    }
                    
                }else{
                    $json["responCode"] = "01";
                    $json["responHead"] = "error";
                    $json["responDesc"] = "Gagal Mendapatkan UUID Registration";
                }
            }else{
                $json["responCode"]="01";
                $json["responHead"]="error";
                $json["responDesc"]="File KTP Tidak Di Temukan<br><b>".$ktp_path."<b>";
            }

            echo json_encode($json);
        }
        
        public function certificatestatus(){
            if (!$this->requireTilaka()) return;
            $userid         = $this->input->post("userid");
            $useridentifier = $this->input->post("useridentifier");
            $registerid     = $this->input->post("registerid");

            $body['user_identifier']=$useridentifier;
            $response = TilakaPlus::checkcertificateuser(json_encode($body));

            if($response['success']){
                $data['CERTIFICATE']      = $response['status'];

                if ($response['status'] === 1 || $response['status'] === 3) {
                    $data['CERTIFICATE_INFO'] = $response['message']['info'];
                } else {
                    $data['CERTIFICATE_INFO'] = isset($response['data'][0]['status']) ? $response['data'][0]['status'] : $response['message']['info'];
                }                
                
                if($response['status']===0){ 
                    if($response['data'][0]['status']==="Expired"){
                        $data['START_ACTIVE'] = DateTime::createFromFormat('Y-m-d H:i:s', $response['data'][0]['start_active_date'])->format('Y-m-d H:i:s');
                        $data['EXPIRED_DATE'] = DateTime::createFromFormat('Y-m-d H:i:s', $response['data'][0]['expiry_date'])->format('Y-m-d H:i:s');
                    }
                }

                if($response['status']===3){
                    if($response['message']['info']==="Aktif"){
                        $data['REVOKE_ID']   = null;
                        $data['ISSUE_ID']    = null;
                        $data['START_ACTIVE'] = DateTime::createFromFormat('Y-m-d H:i:s', $response['data'][0]['start_active_date'])->format('Y-m-d H:i:s');
                        $data['EXPIRED_DATE'] = DateTime::createFromFormat('Y-m-d H:i:s', $response['data'][0]['expiry_date'])->format('Y-m-d H:i:s');
                    }
                }

                if($response['status']===4){
                    $data['USER_IDENTIFIER']  = null;
                    $data['REGISTER_ID']      = null;
                    $data['REVOKE_ID']        = null;
                    $data['ISSUE_ID']         = null;
                }

                $this->md->updatedatauserid($data,$userid);

                $json["responCode"]   = "00";
                $json["responHead"]   = "success";
                $json["responDesc"]   = "success";
                $json['responResult'] = $response;
            }else{
                $json["responCode"]   = "01";
                $json["responHead"]   = "info";
                $json["responDesc"]   = $response['message'];
                $json['responResult'] = $response;
            }
            
            
            echo json_encode($json);
        }

        public function revoke(){
            if (!$this->requireTilaka()) return;
            $useridentifier = $this->input->post("useridentifier");

            $body['user_identifier'] = $useridentifier;
            $body['reason']          = $this->input->post("reasonid");

            $response = TilakaPlus::revoke(json_encode($body));

            if($response['success']){

                $body['user_identifier']=$useridentifier;
                $responsecheckcertificateuser = TilakaPlus::checkcertificateuser(json_encode($body));

                if($responsecheckcertificateuser['success']){
                    $datasimpan['CERTIFICATE']      = $responsecheckcertificateuser['status'];
                    $datasimpan['CERTIFICATE_INFO'] = $responsecheckcertificateuser['message']['info'];
                    $datasimpan['REVOKE_ID']        = $response['data'][0];
                    $datasimpan['ISSUE_ID']         = null;

                    $this->md->updatedatauseridentifier($datasimpan,$useridentifier);

                    $json["responCode"]   = "00";
                    $json["responHead"]   = "success";
                    $json["responDesc"]   = "Data Di Temukan";
                    $json['responResult'] = $response;
                }
            }else{
                $json["responCode"]   = "01";
                $json["responHead"]   = "error";
                $json["responDesc"]   = $response['message'];
                $json['responResult'] = $response;
            }
            

            echo json_encode($json);
        }

        public function reenroll(){
            if (!$this->requireTilaka()) return;
            $bodycheckcertificate     = [];
            $responsecheckcertificate = [];

            $useridentifier    = $this->input->post("useridentifier-reenroll");

            $bodycheckcertificate['user_identifier']=$useridentifier;
            $responsecheckcertificate = TilakaPlus::checkcertificateuser(json_encode($bodycheckcertificate));
            
            if($responsecheckcertificate['success']){
                if($responsecheckcertificate['status']===0 || $responsecheckcertificate['status']===4){
                    $consent_timestamp = date("Y-m-d H:i:s");
                    $consent_text      = "Syarat dan Ketentuan Sebagaimana Yang Telah Di Atur Oleh ".$_SESSION['hospitalname'];
                    $version           = "TNT – v.1.0.1";

                    $registrationid = TilakaPlus::uuidreenroll($useridentifier);

                        if($registrationid!=null){
                            if($registrationid['success']){
                                $datahash = CLIENT_ID_TILAKA.$consent_text.$version.$consent_timestamp;
                                $hash     = hash_hmac('sha256', $datahash, CLIENT_SECRET_TILAKA);
                    
                                $body['registration_id']   = $registrationid['data'][0];
                                $body['consent_text']      = $consent_text;
                                $body['is_approved']       = true;
                                $body['version']           = $version;
                                $body['hash_consent']      = $hash;
                                $body['consent_timestamp'] = $consent_timestamp;
                    
                                $response = TilakaPlus::registerkyc(json_encode($body));
                                
                                if($response['success']){
                                    $bodycheckcertificate['user_identifier']=$useridentifier;
                                    $responsecheckcertificate = TilakaPlus::checkcertificateuser(json_encode($bodycheckcertificate));

                                    if($responsecheckcertificate['success']){
                                        $data['CERTIFICATE']      = $responsecheckcertificate['status'];
                                        $data['CERTIFICATE_INFO'] = $responsecheckcertificate['message']['info'];
                                        $data['ISSUE_ID']         = $response['data'][0];
                                        $this->md->updatedatauseridentifier($data,$useridentifier);
    
                                        $json["responCode"]   = "00";
                                        $json["responHead"]   = "success";
                                        $json["responDesc"]   = "Data Di Temukan";
                                        $json['responResult'] = $response;
                                    }
                                }else{
                                    $json["responCode"]   = "01";
                                    $json["responHead"]   = "error";
                                    $json["responDesc"]   = $response['message'];
                                }
                            }else{
                                $json["responCode"]   = "01";
                                $json["responHead"]   = "error";
                                $json["responDesc"]   = "error";
                                $json['responResult'] = $registrationid;
                            }
                        }else{
                            $json["responCode"]   = "01";
                            $json["responHead"]   = "error";
                            $json["responDesc"]   = "Gagal Mendapatkan UUID Registration";
                        }
                }else{
                    if($responsecheckcertificate['status']==1){
                        $data['CERTIFICATE']      = $responsecheckcertificate['status'];
                        $data['CERTIFICATE_INFO'] = $responsecheckcertificate['message']['info'];
                        $this->md->updatedatauseridentifier($data,$useridentifier);

                        $json["responCode"]   = "01";
                        $json["responHead"]   = "error";
                        $json["responDesc"]   = $responsecheckcertificate['message']['info'];
                        $json["responResult"] = $responsecheckcertificate;
                    }else{
                        $json["responCode"]   = "01";
                        $json["responHead"]   = "error";
                        $json["responDesc"]   = $responsecheckcertificate['data'][0]['status'];
                    }
                }
                
            }

            echo json_encode($json);
        }

        public function activequicksign(){
            if (!$this->requireTilaka('TILAKALITE_URL')) return;
            $response = [];
            $body     = [];

            $logo      = FCPATH."assets/images/clients/dtechnology.png";
            $text      = "Activation Quick Sign ".$this->input->post("useridentifier");
            $rawimages = getQRCode($text, $logo);

            $signatures['user_identifier'] = $this->input->post("useridentifier");
            $signatures['email']           = $this->input->post("email");
            $signatures['signature_image'] = $rawimages;

            $body['request_id']   = generateuuid();
            $body['signatures'][] = $signatures;

            $response = TilakaPlus::requestsignquicksign(json_encode($body));

            $json["responCode"]   = "00";
            $json["responHead"]   = "success";
            $json["responDesc"]   = "success";
            $json['responResult'] = $response;
            

            echo json_encode($json);
        }

        public function regquicksign(){
            if (!$this->requireTilaka()) return;
            $body = [];

            $body['users'][]['email']=$this->input->post("email");
            $response = TilakaPlus::regquicksign(json_encode($body));

            if($response == NULL){

                $json["responCode"] = "01";
                $json["responHead"] = "info";
                $json["responDesc"] = "Tidak mendapatkan response Tilaka";

            }else{
                if(isset($response['error'])){

                    $json["responCode"] = "01";
                    $json["responHead"] = "info";
                    $json["responDesc"] = $response['error'].' ['.$response['path'].']';

                }else{
                    if($response['success']===false){
                        $json["responCode"] = "01";
                        $json["responHead"] = "info";
                        $json["responDesc"] = $response['message'].' ['.$response['data'][0]['error'].']';
                    }else{
                        $data = [];

                        $data['QUICK_SIGN']='P';
                        $data['QUICKSIGN_DATE']=date('Y-m-d H:i:s');

                        $this->md->updatedatauseridentifier($data,$this->input->post("useridentifier"));
                        $json["responCode"] = "00";
                        $json["responHead"] = "success";
                        $json["responDesc"] = "Submit Quick Sign Success";
                    }
                    
                }
            }
            

            echo json_encode($json);
        }

        public function submittemplatequicksign(){
            if (!$this->requireTilaka('ORG_ID')) return;
            $body = [];
            $filedirectory = FCPATH.'assets/templatequicksign/'.ORG_ID.'.pdf';
            $pdfContent    = file_get_contents($filedirectory);
            $pdfData       = base64_encode($pdfContent);

            $assignedusers['user_identifier'] = $this->input->post("useridentifier");
            $assignedusers['email']           = $this->input->post("email");

            $templates['file_name']        = "Dokumen Rekam Medis";
            $templates['template_number']  = $this->input->post("nik");
            $templates['template_file']    = $pdfData;
            $templates['assigned_users'][] = $assignedusers;

            $body['templates'][]=$templates;

            $response = TilakaPlus::submittemplatequicksign(json_encode($body));
            
            if($response == NULL){

                $json["responCode"] = "01";
                $json["responHead"] = "info";
                $json["responDesc"] = "Tidak mendapatkan response Tilaka";

            }else{
                if(isset($response['error'])){

                    $json["responCode"] = "01";
                    $json["responHead"] = "info";
                    $json["responDesc"] = $response['error'].' ['.$response['path'].']';

                }else{
                    if($response['success']===false){
                        if(isset($response['message']) && $response['message'] == 'Failed to process templates'){

                            $data = [];

                            $data['QUICK_SIGN']     = 'T';
                            $data['QUICKSIGN_DATE'] = date('Y-m-d H:i:s');

                            $this->md->updatedatauseridentifier($data,$this->input->post("useridentifier"));

                            $json["responCode"] = "00";
                            $json["responHead"] = "success";
                            $json["responDesc"] = $response['message'].' ['.$response['failed'][0]['error'].']';

                        }else{
                            $json["responCode"] = "01";
                            $json["responHead"] = "info";
                            $json["responDesc"] = $response['message'].' ['.$response['failed'][0]['error'].']';
                        }
                    }else{
                        $data = [];

                        $data['QUICK_SIGN']='T';
                        $data['QUICKSIGN_DATE']=date('Y-m-d H:i:s');

                        $this->md->updatedatauseridentifier($data,$this->input->post("useridentifier"));
                        $json["responCode"] = "00";
                        $json["responHead"] = "success";
                        $json["responDesc"] = "Submit Template Quick Sign Success";
                    }
                    
                }
            }
            

            echo json_encode($json);
        }
	}

?>
