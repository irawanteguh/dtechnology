<?php
    class Modelregistrasi extends CI_Model{

        function registrationRequestId($orgid, $registerid){
            if (!$registerid) return null;
            $logs = $this->db->select('REQUEST_BODY, RESPONSE_BODY')
                ->where('ORG_ID', $orgid)->where('SOURCE', 'TILAKA-REGISTERKYC')
                ->group_start()->like('RESPONSE_BODY', $registerid)->or_like('REQUEST_BODY', $registerid)->group_end()
                ->order_by('REQUEST_ID', 'DESC')->get('dt01_service_api_logs_out')->result_array();
            foreach ($logs as $log) {
                $request = json_decode($log['REQUEST_BODY'], true);
                $response = json_decode($log['RESPONSE_BODY'], true);
                $id = $request['registration_id'] ?? null;
                // Log KTP base64 lama dapat terpotong sebelum penutup JSON.
                if (!is_array($request) && preg_match('/^\s*\{\s*"registration_id"\s*:\s*"([a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12})"\s*,/i', $log['REQUEST_BODY'], $match)) {
                    $id = $match[1];
                }
                if (!empty($response['success']) && is_string($id) && trim($id) !== '' &&
                    (($response['data'][0] ?? null) === $registerid || $id === $registerid)) {
                    return trim($id);
                }
            }
            return null;
        }

        function updateRegistrationId($orgid, $userid, $previous, $registrationid){
            return $this->db->where('ORG_ID', $orgid)->where('USER_ID', $userid)
                ->where('ACTIVE', '1')->where('REGISTER_ID', $previous)
                ->update('dt01_gen_user_data', ['REGISTER_ID' => $registrationid]);
        }

        function datakaryawan($orgid,$parameter){
            $query =
                    "
                        select x.*, upper(left(x.name, 1)) initial,
                               IF(NOW() > x.expired_date, '1', '0') AS status_expdate
                        from(
                            select a.*, date_format(start_Active, '%d.%m.%Y %H:%i:%s')startactive, date_format(expired_date, '%d.%m.%Y %H:%i:%s')expireddate
                            from dt01_gen_user_data a
                            where a.org_id='".$orgid."'
                            and   a.active='1'
                        )x
                        where upper(x.name) like '%".$parameter."%' or x.identity_no like '%".$parameter."%' or upper(x.email) like '%".$parameter."%' or upper(x.user_identifier) like '%".$parameter."%'
                        order by name asc
                    ";

            $recordset = $this->db->query($query);
            $recordset = $recordset->result();
            return $recordset;
        }

        function dataregistrasi($orgid,$userid){
            $query =
                    "
                        select a.*
                        from dt01_gen_user_data a
                        where a.org_id='".$orgid."'
                        and   a.active='1'
                        and   a.user_id='".$userid."'
                    ";

            $recordset = $this->db->query($query);
            $recordset = $recordset->row();
            return $recordset;
        }

        function alasanrevoke(){
            $query =
                    "
                        select 'Resign' keterangan union
                        select 'PHK' keterangan union
                        select 'Habis Kontrak' keterangan union
                        select 'Mutasi' keterangan union
                        select 'Pemindahan Departemen' keterangan union
                        select 'Pindah Divisi' keterangan union
                        select 'Internal Fraud' keterangan union
                        select 'Penutupan Hak Akses' keterangan union
                        select 'Pelanggaran Hukum dari User' keterangan union
                        select 'Perangkat Hilang, Perangkat Dicuri' keterangan
                    ";

            $recordset = $this->db->query($query);
            $recordset = $recordset->result();
            return $recordset;
        }

        function checkemail($userid,$email){
            $query =
                    "
                        select a.*
                        from dt01_gen_user_data a
                        where a.active='1'
                        and   a.user_id<>'".$userid."'
                        and   lower(a.email)=lower('".$email."')
                    ";

            $recordset = $this->db->query($query);
            $recordset = $recordset->row();
            return $recordset;
        }

        function checknik($userid,$nik){
            $query =
                    "
                        select a.*
                        from dt01_gen_user_data a
                        where a.active='1'
                        and   a.user_id<>'".$userid."'
                        and   a.identity_no='".$nik."'
                    ";

            $recordset = $this->db->query($query);
            $recordset = $recordset->row();
            return $recordset;
        }

        function checkrevokeid($orgid,$revokeid){
            $query =
                    "
                        select a.*
                        from dt01_gen_user_data a
                        where a.org_id='".$orgid."'
                        and   a.active='1'
                        and   a.revoke_id='".$revokeid."'
                    ";

            $recordset = $this->db->query($query);
            $recordset = $recordset->row();
            return $recordset;
        }
        
        function checkissueid($orgid,$issueid){
            $query =
                    "
                        select a.*
                        from dt01_gen_user_data a
                        where a.org_id='".$orgid."'
                        and   a.active='1'
                        and   a.issue_id='".$issueid."'
                    ";

            $recordset = $this->db->query($query);
            $recordset = $recordset->row();
            return $recordset;
        } 

        function insertcallback($data){           
            $sql =   $this->db->insert("dt01_gen_callback_it",$data);
            return $sql;
        }

        function insertuser($data){           
            $sql =   $this->db->insert("dt01_gen_user_data",$data);
            return $sql;
        }

        function updatedatauserid($data, $userid){           
            $sql =   $this->db->update("dt01_gen_user_data",$data,array("USER_ID"=>$userid));
            return $sql;
        }

        function updatedataregister($data, $registerid){           
            $sql =   $this->db->update("dt01_gen_user_data",$data,array("REGISTER_ID"=>$registerid));
            return $sql;
        }

        function updatedatauseridentifier($data, $useridentifier){           
            $sql =   $this->db->update("dt01_gen_user_data",$data,array("USER_IDENTIFIER"=>$useridentifier));
            return $sql;
        }

        function updatedatarevokeid($data, $revokeid){           
            $sql =   $this->db->update("dt01_gen_user_data",$data,array("REVOKE_ID"=>$revokeid));
            return $sql;
        }

        function updatedataissueid($data, $issueid){           
            $sql =   $this->db->update("dt01_gen_user_data",$data,array("ISSUE_ID"=>$issueid));
            return $sql;
        }
    }
?>
