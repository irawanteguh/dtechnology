<?php
    class Modelroot extends CI_Model{

        function environment($orgid = null){
            if (empty($orgid)) {
                return [];
            }

            return $this->db
                ->select('ENVIRONMENT_NAME, PROD')
                ->where('ORG_ID', $orgid)
                ->where('ACTIVE', '1')
                ->get('dt01_gen_enviroment_ms')
                ->result_array();
        }

        function menu($parameter){
            $query =
                    "
                        select a.*
                        from dt01_gen_modules_ms a
                        where a.active='1'
                        and   a.parent='C'

                        union

                        select a.*
                        from dt01_gen_modules_ms a
                        where a.active='1'
                        ".$parameter."
                        order by urut asc
                    ";

            $recordset = $this->db->query($query);
            $recordset = $recordset->result_array();
            return $recordset;
        }

        function referensi(){
            $query =
                    "
                        select a.*
                        from dt01_gen_referensi_dt a
                        where a.active='1'
                        order by referensi asc
                    ";

            $recordset = $this->db->query($query);
            $recordset = $recordset->result_array();
            return $recordset;
        }

    }
?>