UPDATE `classrooms`
SET `faculty` = `specialty`
WHERE `faculty` = 'General' OR `faculty` = '';
