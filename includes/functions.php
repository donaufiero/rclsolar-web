<?php

/********************************************************************************************************************************************************
*
*
*Database functions
*
* All queries use prepared statements. Before this, form values were pasted
* straight into the SQL, so an apostrophe ("I'm interested", "O'Brien") broke
* the insert and the lead was lost, and the page/state lookups were open to
* SQL injection.
*
*******************************************************************************************************************************************************/

	// Runs a prepared statement. $types is the mysqli bind string ('ssi'...).
	// Returns a mysqli_result for SELECTs, true/false otherwise.
	function dbQuery($conn, $sql, $types = '', $params = array()){
		$stmt = mysqli_prepare($conn, $sql);
		if(!$stmt) return false;
		if($types !== '') mysqli_stmt_bind_param($stmt, $types, ...$params);
		if(!mysqli_stmt_execute($stmt)) return false;
		$result = mysqli_stmt_get_result($stmt);
		return $result === false ? true : $result;
	}

	function insertLead($firstName, $lastName, $email, $phone, $address, $city, $state, $zip, $specialist, $ref, $referrer, $page, $ip){
		$conn = OpenCon();
		$referrer = $referrer ?? '';
		$sql = "INSERT INTO Leads (leadsFirstName, leadsLastName, leadsEmail, leadsPhone, leadsAddress, leadsCity, leadsState, leadsZip, leadsSpecialist, leadsReferral, leadsReferrer, leadsPage, leadsIPAddress)
				VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)";
		$ok = dbQuery($conn, $sql, 'sssssssssssss', array($firstName, $lastName, $email, $phone, $address, $city, $state, $zip, $specialist, $ref, $referrer, $page, $ip));
		$Rdata = $ok ? 'sucess' : "Error: " . mysqli_error($conn);
		CloseCon($conn);
		return $Rdata;
	}

	function insertCRMLead($firstName, $lastName, $email, $phone, $address, $city, $state, $zip, $specialist, $ref, $ip){
		$conn = OpenCon2();
		$state1 = null;
		$result1 = dbQuery($conn, "SELECT id FROM states WHERE abbrev = ? LIMIT 1", 's', array($state));
		if ($result1 && $row1 = mysqli_fetch_assoc($result1)) {
			$state1 = $row1['id'];
		}
		if($specialist == 'RCL'){
			$specialist = 0;
		} else {
			// Matched by CRM display name, so a specialist's name on the website
			// must match their CRM user's display name exactly.
			$result2 = dbQuery($conn, "SELECT id FROM users WHERE role_id = 7 AND display_name = ?", 's', array($specialist));
			if ($result2 && $row2 = mysqli_fetch_assoc($result2)) {
				$specialist = $row2['id'];
			} else {
				$specialist = 0;
			}
		}
		$sql = "INSERT INTO leads (first_name, last_name, office_origin, received_via, email, home_phone, street, city, state_id, postal_code, current_specialist_id, original_specialist_id, referral, ip_address, cell_phone)
				VALUES (?, ?, 58, 'web', ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?)";
		$ok = dbQuery($conn, $sql, 'ssssssisisss', array($firstName, $lastName, $email, $phone, $address, $city, $state1, $zip, $specialist, $ref, $ip, $phone));
		$Rdata = $ok ? 'sucess' : "Error: " . mysqli_error($conn);
		CloseCon($conn);
		return $Rdata;
	}

	function insertReferral($firstName, $lastName, $email, $phone, $address, $city, $state, $zip, $y_name, $y_phone, $y_email, $ip, $prize){
		$conn = OpenCon();
		$sql = "INSERT INTO Suggested_Leads (suggestedFirstName, suggestedLastName, suggestedEmail, suggestedPhone, suggestedAddress, suggestedCity, suggestedState, suggestedZip, suggestedRefferralName, suggestedRefferalPhone, suggestedReferralEmail, suggestedIPAddress, suggestedPrize)
				VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)";
		$ok = dbQuery($conn, $sql, 'sssssssssssss', array($firstName, $lastName, $email, $phone, $address, $city, $state, $zip, $y_name, $y_phone, $y_email, $ip, $prize));
		$Rdata = $ok ? 'sucess' : "Error: " . mysqli_error($conn);
		CloseCon($conn);
		return $Rdata;
	}

	function insertContact($name, $email, $phone, $message, $ip){
		$conn = OpenCon();
		$sql = "INSERT INTO Contact_Us (contactName, contactPhone, contactEmail, contactMessage, contactIPAddress) VALUES (?,?,?,?,?)";
		$ok = dbQuery($conn, $sql, 'sssss', array($name, $phone, $email, $message, $ip));
		$Rdata = $ok ? 'sucess' : "Error: " . mysqli_error($conn);
		CloseCon($conn);
		return $Rdata;
	}

	function insertNewsletter($email, $ip){
		$conn = OpenCon();
		$ok = dbQuery($conn, "INSERT INTO Newsletter (newsletterEmail, newsletterIPAddress) VALUES (?,?)", 'ss', array($email, $ip));
		$Rdata = $ok ? 'sucess' : "Error: " . mysqli_error($conn);
		CloseCon($conn);
		return $Rdata;
	}

	function getFaqs(){
		$conn = OpenCon();
		$Faq = array();
		$index = 0;
		$result = mysqli_query($conn, "SELECT faqQuestion, faqAnswer FROM Faqs WHERE faqPublished = 'yes' ORDER BY faqSortOrder, fqsId");
		if ($result && mysqli_num_rows($result) > 0) {
			while($row = mysqli_fetch_assoc($result)) {
				$Faq[$index]['question'] = $row['faqQuestion'];
				$Faq[$index]['answer'] = $row['faqAnswer'];
				$index++;
			}
		}else {
			echo 0;
		}
		CloseCon($conn);
		return $Faq;
	}

	// Specialists now come from the Team table (teamIsSpecialist = 'yes').
	// Returns the same keys the old Specialists table did, so the pages that
	// call this didn't need to change.
	function getSpecialist($type){
		$conn = OpenCon();
		$Specialist = array();
		$orders = ($type == 'page') ? 'RAND()' : 'teamSpecialistSortOrder, teamID';
		$sql = "SELECT * FROM Team WHERE teamIsSpecialist = 'yes' AND teamPublished = 'yes' ORDER BY $orders";
		$result = mysqli_query($conn, $sql);
		if ($result && mysqli_num_rows($result) > 0){
			while($row = mysqli_fetch_assoc($result)) {
				$id = $row['teamID'];
				$name = trim($row['teamFirstName']).' '.trim($row['teamLastName']);
				$Specialist[$id]['name'] = $name;
				$Specialist[$id]['first_name'] = trim($row['teamFirstName']);
				$Specialist[$id]['title'] = $row['teamTitle'];
				$Specialist[$id]['email'] = $row['teamEmail'];
				$Specialist[$id]['phone'] = $row['teamPhone'];
				$Specialist[$id]['description'] = $row['teamSpecialistBlurb'];
				$Specialist[$id]['thumb'] = $row['teamThumb'];
				$Specialist[$id]['picture'] = $row['teamPicture'];
				$Specialist[$id]['page_title'] = $name.' RCL Solar Specialist';
				$Specialist[$id]['page_id'] = $row['teamPageId'];
				$Specialist[$id]['about'] = $row['teamAbout'];
				$Specialist[$id]['page'] = 'specialist.php?specialist='.$row['teamPageId'];
			}
		} else if ($type == 'home') {
			$Specialist = "Error: " . mysqli_error($conn);
		}
		CloseCon($conn);
		return $Specialist;
	}

	function getTeam($stat, $who){
		$conn = OpenCon();
		$teams = array();
		$column = ($stat == 'All') ? 'teamGroup' : 'teamPageId';
		$sql = "SELECT * FROM Team WHERE teamPublished = 'yes' AND $column = ? ORDER BY teamSortOrder, teamLastName";
		$result = dbQuery($conn, $sql, 's', array($who));
		if ($result && mysqli_num_rows($result) > 0){
			while($row = mysqli_fetch_assoc($result)) {
				$id = $row['teamID'];
				$teams[$id]['fname'] = $row['teamFirstName'];
				$teams[$id]['lname'] = $row['teamLastName'];
				$teams[$id]['title'] = $row['teamTitle'];
				$teams[$id]['phone'] = $row['teamPhone'];
				$teams[$id]['byline'] = $row['teamByLine'];
				$teams[$id]['thumb'] = $row['teamThumb'];
				$teams[$id]['picture'] = $row['teamPicture'];
				$teams[$id]['about'] = $row['teamAbout'];
				$teams[$id]['page'] = $row['teamPage'];
				$teams[$id]['pageId'] = $row['teamPageId'];
				$teams[$id]['email'] = $row['teamEmail'];
				$teams[$id]['page_title'] = $row['teamPageTitle'];
			}
		}
		CloseCon($conn);
		return $teams;
	}

	function getTestimonials($call){
		$tests = array();
		$index = 0;
		$conn = OpenCon();
		if($call == 'home'){
			$sql = "SELECT * FROM Reviews WHERE reviewStatus = 'published' ORDER BY RAND() LIMIT 4";
		} else {
			$sql = "SELECT * FROM Reviews WHERE reviewStatus = 'published' ORDER BY reviewDate DESC";
		}
		$result = mysqli_query($conn, $sql);
		if ($result && mysqli_num_rows($result) > 0) {
  			while($row = mysqli_fetch_assoc($result)) {
				$tests[$index]['rating'] = $row['reviewRating'];
				$tests[$index]['title'] = $row['reviewTitle'];
				$tests[$index]['review'] = $row['reviewText'];
				$tests[$index]['name'] = $row['reviewName'];
				$tests[$index]['date'] = $row['reviewDate'];
				$index++;
  			}
		} else {
  			echo "0 results";
		}
		CloseCon($conn);
		return $tests;
	}

	// Team sections (web_team_groups). $where: 'team' = Our Team page, 'about' = About page
	function getTeamGroups($where){
		$conn = OpenCon();
		$col = ($where == 'about') ? 'show_on_about' : 'show_on_team_page';
		$groups = array();
		$result = mysqli_query($conn, "SELECT slug, heading FROM web_team_groups WHERE $col = 1 ORDER BY sort_order, id");
		if ($result) {
			while($row = mysqli_fetch_assoc($result)) $groups[] = $row;
		}
		CloseCon($conn);
		return $groups;
	}

	// Homepage slider (web_slides)
	function getSlides(){
		$conn = OpenCon();
		$slides = array();
		$result = mysqli_query($conn, "SELECT * FROM web_slides WHERE published = 1 ORDER BY sort_order, id");
		if ($result) {
			while($row = mysqli_fetch_assoc($result)) $slides[] = $row;
		}
		CloseCon($conn);
		return $slides;
	}

	// Homepage Recent Installations (web_recent_installs)
	function getRecentInstalls(){
		$conn = OpenCon();
		$recents = array();
		$result = mysqli_query($conn, "SELECT * FROM web_recent_installs WHERE published = 1 ORDER BY sort_order, id");
		if ($result) {
			while($row = mysqli_fetch_assoc($result)) $recents[] = $row;
		}
		CloseCon($conn);
		return $recents;
	}

	// Homepage Our Advantages (web_advantages)
	function getAdvantages(){
		$conn = OpenCon();
		$items = array();
		$result = mysqli_query($conn, "SELECT * FROM web_advantages WHERE published = 1 ORDER BY sort_order, id");
		if ($result) {
			while($row = mysqli_fetch_assoc($result)) $items[] = $row;
		}
		CloseCon($conn);
		return $items;
	}

	// Contact info (RCL_Web_Config) as name => value
	function getSiteConfig(){
		$conn = OpenCon();
		$config = array();
		$result = mysqli_query($conn, "SELECT name, value FROM RCL_Web_Config");
		if ($result) {
			while($row = mysqli_fetch_assoc($result)) $config[$row['name']] = $row['value'];
		}
		CloseCon($conn);
		return $config;
	}

/***********************************************************************************************************************************************
*
*
* Website functions non database
*
*
**********************************************************************************************************************************************/

	function emailForms($subject, $addresses, $content ){
		$headers  = 'MIME-Version: 1.0' . "\r\n";
		$headers .= 'Content-type: text/html' . "\r\n";
		$headers = "From: notifications@rclsolar.com\r\n";
		$headers .= 'X-Mailer: PHP/' . phpversion();
        mail($addresses, $subject, $content, $headers);
	}

	function test_input($data) {
   		 if (is_array($data)) {
        		return array_map('test_input', $data); // handle nested arrays safely
    		}
    		// 1) trim ends
    		$data = trim((string)$data);
    		// 2) strip any HTML tags
    		$data = strip_tags($data);
    		// 3) normalize whitespace (keep newlines, collapse runs of spaces/tabs)
    		// collapse multiple spaces/tabs to one
    		$data = preg_replace('/[ \t]+/', ' ', $data);
    		// collapse 3+ newlines to just 2 (optional, keeps paragraphs tidy)
    		$data = preg_replace('/\n{3,}/', "\n\n", $data);
    		return $data;
	}

	function split_name($name) {
    	$name = trim($name);
    	$last_name = (strpos($name, ' ') === false) ? '' : preg_replace('#.*\s([\w-]*)$#', '$1', $name);
    	$first_name = trim( preg_replace('#'.preg_quote($last_name,'#').'#', '', $name ) );
    	return array($first_name, $last_name);
	}

	function countPictures(){
		// Directory
		$directory = "images/gallery";
		// Returns array of files
		$files = scandir($directory);
		// Count number of files and store them to variable..
		$num_files = count($files)-2;
		return $num_files;
	}

	// Gallery photos. Picks up jpg/jpeg/png/webp so uploads from the admin show up.
	function getPictures(){
		$pics = array();
		foreach (glob("images/gallery/*") as $filename) {
			if (preg_match('/\.(jpe?g|png|webp)$/i', $filename)) $pics[] = $filename;
		}
		return $pics;
	}

	function urlCheck($member,$referrer){
		switch ($referrer){
			case 'team':
				$sql = "SELECT teamID FROM Team WHERE teamPageId = ?";
				break;
			case 'sales':
				$sql = "SELECT teamID FROM Team WHERE teamPageId = ? AND teamIsSpecialist = 'yes'";
				break;
			default:
				return 'no';
		}
		$conn = OpenCon();
		$result = dbQuery($conn, $sql, 's', array((string)$member));
		$found = ($result && mysqli_num_rows($result) > 0) ? 'yes' : 'no';
		CloseCon($conn);
		return $found;
	}
?>