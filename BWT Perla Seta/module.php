<?php

declare(strict_types=1);
	class BWTPerlaSeta extends IPSModule
	{
		// Create method: Initializes properties and registers a timer
		public function Create()
		{
			//Never delete this line!
			parent::Create();

			// Register properties
			$this->RegisterPropertyString("IPAddress", '0.0.0.0');
			$this->RegisterPropertyString("Username", 'user');
			$this->RegisterPropertyString("Password", '');
			$this->RegisterPropertyBoolean("HTTPUpdateTimer", false);
			$this->RegisterPropertyBoolean("DailyData", false);
			$this->RegisterPropertyBoolean("MonthlyData", false);
			$this->RegisterPropertyBoolean("YearlyData", false);
			$this->RegisterPropertyBoolean("DebugLog", false);

				// Register a timer
			$this->RegisterTimer("BWTPerla_UpdateTimer", 0, 'BWTPerla_Update($_IPS[\'TARGET\']);');

			// HTML-SDK tile
			$this->SetVisualizationType(1);
		}

		// Destroy method: Cleanup if necessary
		public function Destroy()
		{
			//Never delete this line!
			parent::Destroy();
		}

		// ApplyChanges method: Called after properties are changed
		public function ApplyChanges()
		{
			//Never delete this line!
			parent::ApplyChanges();

			// Generate Profiles & Variables
	        $this->registerProfiles();
    	    $this->registerVariables();

        	// Set Timer
        	if ($this->ReadPropertyBoolean("HTTPUpdateTimer")) {
            	$this->SetTimerInterval("BWTPerla_UpdateTimer", 60000);
        	} else {
            	$this->SetTimerInterval("BWTPerla_UpdateTimer", 0);
        	}
		}

		#================================================================================================
		// Update method: Fetches data and updates variables
		public function Update() {
		#================================================================================================
		
			$semaphore = 'BWTPerla'.$this->InstanceID.'_Update';
			$this->log('Update - Try to enter Semaphore');
			if (IPS_SemaphoreEnter($semaphore, 0) == false) {
				$this->log('Update - Semaphore not avaible');
				return false;
			};
			$this->log('Update - Semaphore entered');
	
			// HTTP status request
			$data = $this->SendHTTPCommand('GetCurrentData');
			$this->log('Empfangene Daten:');
			if ($data == false) {
			IPS_SemaphoreLeave($semaphore);
			$this->log('Update - Keine Daten empfangen');
			$this->log('Update - Semaphore leaved');
			return false;
			} else {
			// set values to variables
			if ($this->ReadPropertyBoolean("DebugLog")) {
				$this->log(print_r($data, true));
				$this->log(print_r(array_keys($data), true));
			}
		
				//--- Identification
			$this->SetValue("ActiveErrorIDs", (int)($data['ActiveErrorIDs'] ?? 0));
			$this->SetValue("BlendedWaterSinceSetup_l", (int)($data['BlendedWaterSinceSetup_l'] ?? 0));
	
			$this->SetValue("CapacityColumn1_ml_dH", (int)($data['CapacityColumn1_ml_dH'] ?? 0));
			$this->SetValue("CapacityColumn2_ml_dH", (int)($data['CapacityColumn2_ml_dH'] ?? 0));
			$this->SetValue("CurrentFlowrate_l_h", (int)($data['CurrentFlowrate_l_h'] ?? 0));
			$this->SetValue("DosingSinceSetup_ml", (int)($data['DosingSinceSetup_ml'] ?? 0));
			$this->SetValue("FirmwareVersion", (string)($data['FirmwareVersion'] ?? ''));
			$this->SetValue("HardnessIN_CaCO3", (int)($data['HardnessIN_CaCO3'] ?? 0));
			$this->SetValue("HardnessIN_dH", (int)($data['HardnessIN_dH'] ?? 0));
			$this->SetValue("HardnessIN_fH", (int)($data['HardnessIN_fH'] ?? 0));
			$this->SetValue("HardnessIN_mmol_l", (int)($data['HardnessIN_mmol_l'] ?? 0));
			$this->SetValue("HardnessOUT_CaCO3", (int)($data['HardnessOUT_CaCO3'] ?? 0));
			$this->SetValue("HardnessOUT_dH", (int)($data['HardnessOUT_dH'] ?? 0));
			$this->SetValue("HardnessOUT_fH", (int)($data['HardnessOUT_fH'] ?? 0));
			$this->SetValue("HardnessOUT_mmol_l", (int)($data['HardnessOUT_mmol_l'] ?? 0));
			$this->SetValue("HolidayModeStartTime", (int)($data['HolidayModeStartTime'] ?? 0));
			$this->SetValue("LastRegenerationColumn1", (int)(strtotime($data['LastRegenerationColumn1'] ?? '') ?: 0));
			$this->SetValue("LastRegenerationColumn2", (int)(strtotime($data['LastRegenerationColumn2'] ?? '') ?: 0));
			$this->SetValue("LastServiceCustomer", (int)(strtotime($data['LastServiceCustomer'] ?? '') ?: 0));
			$this->SetValue("LastServiceTechnican", (int)(strtotime($data['LastServiceTechnican'] ?? '') ?: 0));
			$this->SetValue("OutOfService", (bool)($data['OutOfService'] ?? false));
			$this->SetValue("RegenerationCounterColumn1", (int)($data['RegenerationCounterColumn1'] ?? 0));
			$this->SetValue("RegenerationCounterColumn2", (int)($data['RegenerationCounterColumn2'] ?? 0));
			$this->SetValue("RegenerationCountSinceSetup", (int)($data['RegenerationCountSinceSetup'] ?? 0));
			$this->SetValue("RegenerativLevel", (int)($data['RegenerativLevel'] ?? 0));
			$this->SetValue("RegenerativRemainingDays", (int)($data['RegenerativRemainingDays'] ?? 0));
			$this->SetValue("RegenerativSinceSetup_g", (int)($data['RegenerativSinceSetup_g'] ?? 0));
			$this->SetValue("ShowError", (bool)($data['ShowError'] ?? false));
			$this->SetValue("WaterTreatedCurrentDay_l", (int)($data['WaterTreatedCurrentDay_l'] ?? 0));
			$this->SetValue("WaterTreatedCurrentMonth_l", (int)($data['WaterTreatedCurrentMonth_l'] ?? 0));
			$this->SetValue("WaterTreatedCurrentYear_l", (int)($data['WaterTreatedCurrentYear_l'] ?? 0));
			$this->PushVisualization();
			}
			// Get Daily Data
			if ($this->ReadPropertyBoolean("DailyData")) {
				$data = $this->SendHTTPCommand('GetDailyData');
				if ($data == false) {
					IPS_SemaphoreLeave($semaphore);
					$this->log('Update - Keine Tages Statistik Daten empfangen');
					$this->log('Update - Semaphore leaved');
					return false;
				} else {
					$DailyParent = $this->GetIDForIdent('WaterTreatedCurrentDay_l');
					$this->log('Update - Tages Kategorie Id: ' . $DailyParent);
					for ($i = 0; $i <= 23; $i++) {
						if ($i < 10) {
							$Hour = "0" . $i;
						} else {
							$Hour = $i;
						}
						$this->log("Daily key: " . $Hour .  "00_" . $Hour . "29_l");
						if ($VarId = @IPS_GetObjectIDByIdent($Hour . "00" . $Hour . "29", $DailyParent)) {
							SetValue($VarId, (int)($data[$Hour .  "00_" . $Hour . "29_l"] ?? 0));
						}
						if ($VarId = @IPS_GetObjectIDByIdent($Hour . "30" . $Hour . "59", $DailyParent)) {
							SetValue($VarId, (int)($data[$Hour .  "30_" . $Hour . "59_l"] ?? 0));
						}
					}
				}
			}
			// Get Monthly Data
			if ($this->ReadPropertyBoolean("MonthlyData")) {
				$data = $this->SendHTTPCommand('GetMonthlyData');
				if ($data == false) {
					IPS_SemaphoreLeave($semaphore);
					$this->log('Update - Keine Monats Statistik Daten empfangen');
					$this->log('Update - Semaphore leaved');
					return false;
				} else {
					$MontlyDataCategory = $this->GetIDForIdent('WaterTreatedCurrentMonth_l');
					$this->log('Update - Monats Kategorie Id: ' . $MontlyDataCategory);
					for ($i = 1; $i <= 31; $i++) {
						if ($i < 10) {
							$Day = "0" . $i;
						} else {
							$Day = $i;
						}
						$this->log("Montly key: " . "Day" . $Day . "_l");
						if ($VarId = @IPS_GetObjectIDByIdent("Day" . $Day, $MontlyDataCategory)) {
							SetValue($VarId, (int)($data["Day" . $Day . "_l"] ?? 0));
						}
					}
				}
			}
			// Get Yearly Data
			if ($this->ReadPropertyBoolean("YearlyData")) {
				$data = $this->SendHTTPCommand('GetYearlyData');
				if ($data == false) {
					IPS_SemaphoreLeave($semaphore);
					$this->log('Update - Keine Jahres Statistik Daten empfangen');
					$this->log('Update - Semaphore leaved');
					return false;
				} else {
					$YearlyDataCategory = $this->GetIDForIdent('WaterTreatedCurrentYear_l');
					$this->log('Update - Jahres Kategorie Id: ' . $YearlyDataCategory);
					for ($i = 1; $i <= 12; $i++) {
						if ($i < 10) {
							$Year = "0" . $i;
						} else {
							$Year = $i;
						}
						$this->log("Montly key: " . "Month" . $Year . "_l");
						if ($VarId = @IPS_GetObjectIDByIdent("Month" . $Year, $YearlyDataCategory)) {
							SetValue($VarId, (int)($data["Month" . $Year . "_l"] ?? 0));
						}
					}
				}
			}
			IPS_SemaphoreLeave($semaphore);
			$this->log('Update - Semaphore leaved');
		}
	

		#================================================================================================
		// GetVisualizationTile: HTML-SDK tile, current state is embedded so the tile is complete when opened
		public function GetVisualizationTile()
		{
			$html = file_get_contents(__DIR__ . '/module.html');
			$image = 'data:image/png;base64,' . base64_encode(file_get_contents(__DIR__ . '/softener.png'));
			$html = str_replace('__DEVICE_IMAGE__', $image, $html);
			return str_replace('__INITIAL_STATE__', json_encode($this->BuildVisualizationState(), JSON_HEX_TAG | JSON_HEX_AMP), $html);
		}

		// PushVisualization: sends the current state to the open tile
		private function PushVisualization()
		{
			$this->UpdateVisualizationValue(json_encode($this->BuildVisualizationState()));
		}

		private function BuildVisualizationState(): array
		{
			$errorCode = (int)$this->GetValue('ActiveErrorIDs');
			$error = $errorCode > 0 ? $this->GetErrorInfo($errorCode) : ['text' => '', 'color' => '#c62828'];
			return [
				'hardness' => (int)$this->GetValue('HardnessIN_dH'),
				'dailyLiters' => (int)$this->GetValue('WaterTreatedCurrentDay_l'),
				'columns' => [
					[
						'lastRegeneration' => (int)$this->GetValue('LastRegenerationColumn1'),
						'regenerations' => (int)$this->GetValue('RegenerationCounterColumn1'),
					],
					[
						'lastRegeneration' => (int)$this->GetValue('LastRegenerationColumn2'),
						'regenerations' => (int)$this->GetValue('RegenerationCounterColumn2'),
					],
				],
				'error' => $error['text'],
				'errorColor' => $error['color'],
			];
		}

		// Text and color come from the BWTPerla_ErrorCode profile association (yellow warnings, red errors)
		private function GetErrorInfo(int $code): array
		{
			$info = ['text' => sprintf($this->Translate('Fehlercode %d'), $code), 'color' => '#c62828'];
			$profile = IPS_GetVariableProfile('BWTPerla_ErrorCode');
			foreach ($profile['Associations'] ?? [] as $association) {
				if ((int)$association['Value'] === $code) {
					$info['text'] = (string)$association['Name'];
					if ((int)$association['Color'] >= 0) {
						$info['color'] = sprintf('#%06X', (int)$association['Color']);
					}
					break;
				}
			}
			return $info;
		}

		#================================================================================================
		// SendHTTPCommand method: Sends HTTP requests to the device
    	protected function SendHTTPCommand($command) {
        #================================================================================================
        	$IPAddress = trim($this->ReadPropertyString("IPAddress"));
        	$Username = trim($this->ReadPropertyString("Username"));
        	$Password = trim($this->ReadPropertyString("Password"));
        	$this->log('SendHTTPCommand - Begin');
        	// check if IP is configured and valid
        	if ($IPAddress == "0.0.0.0") {
            	$this->SetStatus(200); // no configuration done
            	return false;
        	} elseif (filter_var($IPAddress, FILTER_VALIDATE_IP) == false) {
            	$this->SetStatus(201); // no valid IP configured
            	return false;
        	}
        	$this->log('Http Request send');
        	switch ($command) {
            	case 'GetDailyData':
                	$URL = 'http://' . $IPAddress . ':8080/api/GetDailyData';
                	break;
				case 'GetMonthlyData':
					$URL = 'http://' . $IPAddress . ':8080/api/GetMonthlyData';
					break;
				case 'GetYearlyData':
					$URL = 'http://' . $IPAddress . ':8080/api/GetYearlyData';
					break;
				default:
                	$URL = 'http://' . $IPAddress . ':8080/api/GetCurrentData';
                	break;
        	}
			$ch = curl_init();
			curl_setopt_array($ch, [
				CURLOPT_URL => $URL,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
				CURLOPT_USERPWD => $Username . ':' . $Password,
				CURLOPT_TIMEOUT => 30,
				CURLOPT_HEADER => true
			]);
			$response = curl_exec($ch);
			if ($response === false) {
				$this->log('Http Request on error: ' . curl_error($ch));
				curl_close($ch);
				$this->SetStatus(202); // No Device at IP
				$this->log('SendHTTPCommand - End');
				return false;
			}
			$this->log('Http Request finished');
			$header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
			$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
			curl_close($ch);
			$header = substr($response, 0, $header_size);
			$body = substr($response, $header_size);
			if ($this->ReadPropertyBoolean("DebugLog")) {
				$this->log("Response: " . $response);
				$this->log("Header: " . $header);
				$this->log("Body: " . $body);
			}
			if ($httpCode === 200) {
				$this->log("BWT Perla found");
				$this->SetStatus(102); // BWT Perl found
			} else {
				$this->log("Other Device found");
				$this->SetStatus(202); // No Device at IP
			}
        	$this->log('SendHTTPCommand - End');
			if (!mb_check_encoding($body, 'UTF-8')) {
				$body = mb_convert_encoding($body, 'UTF-8', 'ISO-8859-1');
			}
			return json_decode($body, true, 1000, JSON_INVALID_UTF8_IGNORE);
    	}

    	#================================================================================================
		// log method: Logs messages if DebugLog is enabled
		protected function log( string $text ) {
    	#================================================================================================
		if ( $this->ReadPropertyBoolean("DebugLog") ) {
            	$this->SendDebug( "BWT Perla", $text, 0 );
        	};
    	}

		#================================================================================================
		// RegisterDailyStatisticVariables method: Registers daily statistic variables
		protected function RegisterDailyStatisticVariables(int $Parent){
		#================================================================================================
			for ($i = 0; $i <= 23; $i++) {
				if ($i < 10) {
					$Hour = "0" . $i;
				} else {
					$Hour = $i;
				}
				if (!@IPS_GetObjectIDByIdent($Hour . "00" . $Hour . "29", $Parent)) {
					IPS_SetParent($this->RegisterVariableInteger($Hour . "00" . $Hour . "29", $Hour . ":00-" . $Hour . ":29", "BWTPerla_Liter", (int)(100 . $i)), $Parent);
				}
				if (!@IPS_GetObjectIDByIdent($Hour . "30" . $Hour . "59", $Parent)) {
					IPS_SetParent($this->RegisterVariableInteger($Hour . "30" . $Hour . "59", $Hour . ":30-" . $Hour . ":59", "BWTPerla_Liter", (int)(100 . $i)), $Parent);
				}
			}
		}

		#===============================================================================================
		// UnregisterDailyStatisticVariables method: Unregisters daily statistic variables
		protected function UnregisterDailyStatisticVariables(int $Parent) {
		#===============================================================================================
			for ($i = 0; $i <= 23; $i++) {
				if ($i < 10) {
					$Hour = "0" . $i;
				} else {
					$Hour = $i;
				}
				if ($VarId = @IPS_GetObjectIDByIdent($Hour . "00" . $Hour . "29", $Parent)) {
					IPS_DeleteVariable($VarId);
				}
				if ($VarId = @IPS_GetObjectIDByIdent($Hour . "30" . $Hour . "59", $Parent)) {
					IPS_DeleteVariable($VarId);
				}
			}
		}

		#================================================================================================
		// RegisterMontlyStatisticVariables method: Registers monthly statistic variables
		protected function RegisterMontlyStatisticVariables(int $Parent) {
		#================================================================================================
			for ($i = 1; $i <= 31; $i++) {
				if ($i < 10) {
					$Day = "0" . $i;
				} else {
					$Day = $i;
				}
				if (!@IPS_GetObjectIDByIdent("Day" . $Day, $Parent)) {
					IPS_SetParent($this->RegisterVariableInteger("Day" . $Day, $this->Translate("Day") . " " . $Day, "BWTPerla_Liter", (int)(200 . $i)), $Parent);
				}
			}
		}

		#===============================================================================================
		// UnregisterMontlyStatisticVariables method: Unregisters monthly statistic variables
		protected function UnregisterMontlyStatisticVariables(int $Parent) {
		#===============================================================================================
			for ($i = 1; $i <= 31; $i++) {
				if ($i < 10) {
					$Day = "0" . $i;
				} else {
					$Day = $i;
				}
				if ($VarId = @IPS_GetObjectIDByIdent("Day" . $Day, $Parent)) {
					IPS_DeleteVariable($VarId);
				}
			} 
		}

		#===============================================================================================
		// RegisterYearlyStatisticVariables method: Registers yearly statistic variables
		protected function RegisterYearlyStatisticVariables(int $Parent) {
		#===============================================================================================
			for ($i = 1; $i <= 12; $i++) {
				if ($i < 10) {
					$Year = "0" . $i;
				} else {
					$Year = $i;
				}
				if (!@IPS_GetObjectIDByIdent("Month" . $Year, $Parent)) {
					IPS_SetParent($this->RegisterVariableInteger("Month" . $Year, $this->Translate("Month") . " " . $Year, "BWTPerla_Liter", (int)(300 . $i)), $Parent);
				}
			}
		}

		#===============================================================================================
		// UnregisterYearlyStatisticVariables method: Unregisters yearly statistic variables
		protected function UnregisterYearlyStatisticVariables(int $Parent) {
		#===============================================================================================
			for ($i = 1; $i <= 12; $i++) {
				if ($i < 10) {
					$Year = "0" . $i;
				} else {
					$Year = $i;
				}
				if ($VarId = @IPS_GetObjectIDByIdent("Month" . $Year, $Parent)) {
					IPS_DeleteVariable($VarId);
				}
			} 
		}

    	#================================================================================================
		protected function registerVariables() {
    	#================================================================================================

			//--- Basic Data ---------------------------------------------------------
			$this->RegisterVariableInteger("ActiveErrorIDs", $this->Translate("ActiveErrorIDs"), "BWTPerla_ErrorCode", 10);
			$this->RegisterVariableString("FirmwareVersion", $this->Translate("FirmwareVersion"), "", 11);			
			$this->RegisterVariableInteger("HolidayModeStartTime", $this->Translate("HolidayModeStartTime"), "", 12 );
			$this->RegisterVariableBoolean("OutOfService", $this->Translate("OutOfService"), "BWTPerla_Switch", 13 );
			$this->RegisterVariableBoolean("ShowError", $this->Translate("ShowError"), "BWTPerla_Switch", 14 );
			$this->RegisterVariableInteger("LastServiceCustomer", $this->Translate("LastServiceCustomer"), "~UnixTimestamp", 15);
			$this->RegisterVariableInteger("LastServiceTechnican", $this->Translate("LastServiceTechnican"), "~UnixTimestamp", 16);
			$this->RegisterVariableInteger("BlendedWaterSinceSetup_l", $this->Translate("BlendedWaterSinceSetup_l"), "BWTPerla_Liter", 17 );
			$this->RegisterVariableInteger("DosingSinceSetup_ml", $this->Translate("DosingSinceSetup_ml"), "BWTPerla_Milliliter", 18 );
			$this->RegisterVariableInteger("RegenerationCountSinceSetup", $this->Translate("RegenerationCountSinceSetup"), "", 19 );
			$this->RegisterVariableInteger("RegenerativLevel", $this->Translate("RegenerativLevel"), "BWTPerla_Prozent", 20);
			$this->RegisterVariableInteger("RegenerativRemainingDays", $this->Translate("RegenerativRemainingDays"), "BWTPerla_Tage", 21);
			$this->RegisterVariableInteger("RegenerativSinceSetup_g", $this->Translate("RegenerativSinceSetup_g"), "BWTPerla_Gramm", 22);
			$this->RegisterVariableInteger("CurrentFlowrate_l_h", $this->Translate("CurrentFlowrate_l_h"), "BWTPerla_Liter_pro_Stunde", 23 );
			$this->RegisterVariableInteger("CapacityColumn1_ml_dH", $this->Translate("CapacityColumn1_ml_dH"), "BWTPerla_Milliliter_Deutsche_Haertungsgrad", 24);
			$this->RegisterVariableInteger("CapacityColumn2_ml_dH", $this->Translate("CapacityColumn2_ml_dH"), "BWTPerla_Milliliter_Deutsche_Haertungsgrad", 25 );
			$this->RegisterVariableInteger("HardnessIN_CaCO3", $this->Translate("HardnessIN_CaCO3"), "BWTPerla_ppm_CaCO3", 26 );
			$this->RegisterVariableInteger("HardnessOUT_CaCO3", $this->Translate("HardnessOUT_CaCO3"), "BWTPerla_ppm_CaCO3", 27 );
			$this->RegisterVariableInteger("HardnessIN_dH", $this->Translate("HardnessIN_dH"), "BWTPerla_Deutsche_Haertungsgrad", 28 );
			$this->RegisterVariableInteger("HardnessOUT_dH", $this->Translate("HardnessOUT_dH"), "BWTPerla_Deutsche_Haertungsgrad", 29 );
			$this->RegisterVariableInteger("HardnessIN_fH", $this->Translate("HardnessIN_fH"), "BWTPerla_Franzoesische_Haertungsgrad", 30 );
			$this->RegisterVariableInteger("HardnessOUT_fH", $this->Translate("HardnessOUT_fH"), "BWTPerla_Franzoesische_Haertungsgrad", 31 );
			$this->RegisterVariableInteger("HardnessIN_mmol_l", $this->Translate("HardnessIN_mmol_l"), "BWTPerla_MilliMol_pro_Liter", 32 );
			$this->RegisterVariableInteger("HardnessOUT_mmol_l", $this->Translate("HardnessOUT_mmol_l"), "BWTPerla_MilliMol_pro_Liter", 33 );
			$this->RegisterVariableInteger("LastRegenerationColumn1", $this->Translate("LastRegenerationColumn1"), "~UnixTimestamp", 34);
			$this->RegisterVariableInteger("LastRegenerationColumn2", $this->Translate("LastRegenerationColumn2"), "~UnixTimestamp", 35);
			$this->RegisterVariableInteger("RegenerationCounterColumn1", $this->Translate("RegenerationCounterColumn1"), "", 36);
			$this->RegisterVariableInteger("RegenerationCounterColumn2", $this->Translate("RegenerationCounterColumn2"), "", 37);
			$this->RegisterVariableInteger("WaterTreatedCurrentDay_l", $this->Translate("WaterTreatedCurrentDay_l"), "BWTPerla_Liter", 100);
			$this->RegisterVariableInteger("WaterTreatedCurrentMonth_l", $this->Translate("WaterTreatedCurrentMonth_l"), "BWTPerla_Liter", 200);
			$this->RegisterVariableInteger("WaterTreatedCurrentYear_l", $this->Translate("WaterTreatedCurrentYear_l"), "BWTPerla_Liter", 300);

			//---- Variable für Archiv konfigurieren
			$archiveIDs = IPS_GetInstanceListByModuleID('{43192F0B-135B-4CE7-A0A7-1475603F3060}');
			if (count($archiveIDs) > 0) {
				$archiveID = $archiveIDs[0];
				if (!AC_GetLoggingStatus ($archiveID, $this->GetIDForIdent("WaterTreatedCurrentDay_l"))) {
					AC_SetLoggingStatus($archiveID, $this->GetIDForIdent("WaterTreatedCurrentDay_l"), true);
					AC_SetAggregationType($archiveID, $this->GetIDForIdent("WaterTreatedCurrentDay_l"), 1);
				}
			}

			//---- Statistik
			// Daliy Statistik 
			if ($this->ReadPropertyBoolean("DailyData")) {
				// Erstellen der Daily Variabeln
				if ($DailyParent = $this->GetIDForIdent("WaterTreatedCurrentDay_l")) {
					// Variablen werden erstellt
					$this->RegisterDailyStatisticVariables($DailyParent);
				}
			} else {
				// Löschen der Daily Variabeln
				if ($DailyParent = $this->GetIDForIdent("WaterTreatedCurrentDay_l")) {
					$this->UnregisterDailyStatisticVariables($DailyParent);
				}
			}
			// Monthly Statistik
			if ($this->ReadPropertyBoolean("MonthlyData")) {
				if ($MonthlyParent = $this->GetIDForIdent('WaterTreatedCurrentMonth_l')) {
					// Variabeln werden erstellt
					$this->RegisterMontlyStatisticVariables($MonthlyParent);
				}
			} else {
				// Löschen der Montly Variabeln
				if ($MonthlyParent = $this->GetIDForIdent('WaterTreatedCurrentMonth_l')) {
					// Variabeln werden gelöscht
					$this->UnregisterMontlyStatisticVariables($MonthlyParent);
				}
			}
			// Yearly Statistick
			if ($this->ReadPropertyBoolean("YearlyData")) {
				if ($YearlyParent = $this->GetIDForIdent('WaterTreatedCurrentYear_l')) {
					// Variabeln erstellen
					$this->RegisterYearlyStatisticVariables($YearlyParent);
				}
			} else {
				// Löschen der Yearly Variabeln
				if ($YearlyParent = $this->GetIDForIdent('WaterTreatedCurrentYear_l')) {
					// Löschen der Variabeln
					$this->UnregisterYearlyStatisticVariables($YearlyParent);
				}
			}
		}

    	#================================================================================================
		// registerProfiles method: Registers variable profiles
		protected function registerProfiles() {
    	#================================================================================================
			// Generate Variable Profiles
			if (!IPS_VariableProfileExists('BWTPerla_ErrorCode')) {
				IPS_CreateVariableProfile('BWTPerla_ErrorCode', 1);
				IPS_SetVariableProfileIcon('BWTPerla_ErrorCode', '');
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 0, $this->Translate("Error Code 0"), "", 0x00FF00);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 1, $this->Translate("Error Code 1"), "", 0xFF0000);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 2, $this->Translate("Error Code 2"), "", 0xFF0000);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 3, $this->Translate("Error Code 3"), "", 0xFF0000);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 5, $this->Translate("Warning Code 5"), "", 0xFFFF00);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 8, $this->Translate("Error Code 8"), "", 0xFF0000);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 9, $this->Translate("Error Code 9"), "", 0xFF0000);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 10, $this->Translate("Error Code 10"), "", 0xFF0000);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 12, $this->Translate("Error Code 12"), "", 0xFF0000);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 13, $this->Translate("Error Code 13"), "", 0xFF0000);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 14, $this->Translate("Error Code 14"), "", 0xFF0000);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 15, $this->Translate("Warning Code 15"), "", 0xFFFF00);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 16, $this->Translate("Warning Code 16"), "", 0xFFFF00);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 21, $this->Translate("Error Code 21"), "", 0xFF0000);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 22, $this->Translate("Error Code 22"), "", 0xFF0000);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 25, $this->Translate("Warning Code 25"), "", 0xFFFF00);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 26, $this->Translate("Error Code 26"), "", 0xFF0000);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 27, $this->Translate("Error Code 27"), "", 0xFF0000);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 32, $this->Translate("Warning Code 32"), "", 0xFFFF00);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 33, $this->Translate("Warning Code 33"), "", 0xFFFF00);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 34, $this->Translate("Warning Code 34"), "", 0xFFFF00);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 35, $this->Translate("Warning Code 35"), "", 0xFFFF00);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 36, $this->Translate("Warning Code 36"), "", 0xFFFF00);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 43, $this->Translate("Error Code 43"), "", 0xFF0000);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 44, $this->Translate("Error Code 44"), "", 0xFF0000);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 45, $this->Translate("Error Code 45"), "", 0xFF0000);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 46, $this->Translate("Error Code 46"), "", 0xFF0000);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 54, $this->Translate("Warning Code 54"), "", 0xFFFF00);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 55, $this->Translate("Warning Code 55"), "", 0xFFFF00);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 56, $this->Translate("Error Code 56"), "", 0xFF0000);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 57, $this->Translate("Error Code 57"), "", 0xFF0000);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 58, $this->Translate("Error Code 58"), "", 0xFF0000);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 59, $this->Translate("Error Code 59"), "", 0xFF0000);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 61, $this->Translate("Warning Code 61"), "", 0xFFFF00);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 62, $this->Translate("Warning Code 62"), "", 0xFFFF00);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 63, $this->Translate("Warning Code 63"), "", 0xFFFF00);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 64, $this->Translate("Warning Code 64"), "", 0xFFFF00);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 65, $this->Translate("Error Code 65"), "", 0xFF0000);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 66, $this->Translate("Warning Code 66"), "", 0xFFFF00);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 67, $this->Translate("Warning Code 67"), "", 0xFFFF00);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 68, $this->Translate("Error Code 68"), "", 0xFF0000);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 74, $this->Translate("Warning Code 74"), "", 0xFFFF00);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 75, $this->Translate("Warning Code 75"), "", 0xFFFF00);
				IPS_SetVariableProfileAssociation("BWTPerla_ErrorCode", 88, $this->Translate("Warning Code 88"), "", 0xFFFF00);
			}
		
			if (!IPS_VariableProfileExists('BWTPerla_Switch')) {
				IPS_CreateVariableProfile('BWTPerla_Switch', 0);
				IPS_SetVariableProfileIcon('BWTPerla_Switch', '');
				IPS_SetVariableProfileAssociation("BWTPerla_Switch", 0, $this->Translate("Off"), "", 0x00FF00);
				IPS_SetVariableProfileAssociation("BWTPerla_Switch", 1, $this->Translate("On"), "", 0xFF0000);
			}

			if (!IPS_VariableProfileExists('BWTPerla_Liter')) {
				IPS_CreateVariableProfile('BWTPerla_Liter', 1);
				IPS_SetVariableProfileText('BWTPerla_Liter', '', ' l');
			}

			if (!IPS_VariableProfileExists('BWTPerla_Milliliter_Deutsche_Haertungsgrad')) {
				IPS_CreateVariableProfile('BWTPerla_Milliliter_Deutsche_Haertungsgrad', 1);
				IPS_SetVariableProfileText('BWTPerla_Milliliter_Deutsche_Haertungsgrad', '', ' ml*°dH');
			}

			if (!IPS_VariableProfileExists('BWTPerla_Liter_pro_Stunde')) {
				IPS_CreateVariableProfile('BWTPerla_Liter_pro_Stunde', 1);
				IPS_SetVariableProfileText('BWTPerla_Liter_pro_Stunde', '', ' l/h');
			}

			if (!IPS_VariableProfileExists('BWTPerla_Milliliter')) {
				IPS_CreateVariableProfile('BWTPerla_Milliliter', 1);
				IPS_SetVariableProfileText('BWTPerla_Milliliter', '', ' ml');
			}
	
			if (!IPS_VariableProfileExists('BWTPerla_ppm_CaCO3')) {
				IPS_CreateVariableProfile('BWTPerla_ppm_CaCO3', 1);
				IPS_SetVariableProfileText('BWTPerla_ppm_CaCO3', '', ' ppm CaCO3');
			}

			if (!IPS_VariableProfileExists('BWTPerla_Deutsche_Haertungsgrad')) {
				IPS_CreateVariableProfile('BWTPerla_Deutsche_Haertungsgrad', 1);
				IPS_SetVariableProfileText('BWTPerla_Deutsche_Haertungsgrad', '', ' °dH');
			}

			if (!IPS_VariableProfileExists('BWTPerla_Franzoesische_Haertungsgrad')) {
				IPS_CreateVariableProfile('BWTPerla_Franzoesische_Haertungsgrad', 1);
				IPS_SetVariableProfileText('BWTPerla_Franzoesische_Haertungsgrad', '', ' °fH');
			}

			if (!IPS_VariableProfileExists('BWTPerla_MilliMol_pro_Liter')) {
				IPS_CreateVariableProfile('BWTPerla_MilliMol_pro_Liter', 1);
				IPS_SetVariableProfileText('BWTPerla_MilliMol_pro_Liter', '', ' mmol/l');
			}

			if (!IPS_VariableProfileExists('BWTPerla_Tage')) {
				IPS_CreateVariableProfile('BWTPerla_Tage', 1);
				IPS_SetVariableProfileText('BWTPerla_Tage', '', ' Tage');
			}

			if (!IPS_VariableProfileExists('BWTPerla_Prozent')) {
				IPS_CreateVariableProfile('BWTPerla_Prozent', 1);
				IPS_SetVariableProfileText('BWTPerla_Prozent', '', ' %');
			}

			if (!IPS_VariableProfileExists('BWTPerla_Gramm')) {
				IPS_CreateVariableProfile('BWTPerla_Gramm', 1);
				IPS_SetVariableProfileText('BWTPerla_Gramm', '', ' g');
			}
		}		

	}