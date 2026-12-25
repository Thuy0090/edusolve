$sql = 'INSERT INTO AIInteractions (user_id, question_id, interaction_type, prompt_text, response_text, is_success, error_code, created_at)
                VALUES (:user_id, :question_id, :interaction_type, :prompt_text, :response_text, :is_success, :error_code, GETDATE())';
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            ':user_id'          => $userId,
            ':question_id'      => $questionId,
            ':interaction_type' => 'CN22_HINT',
            ':prompt_text'      => $promptText,
            ':response_text'    => $responseText,
            ':is_success'       => $isSuccess ? 1 : 0,
            ':error_code'       => $errorCode,
        ]);
    } catch (Throwable $e) {
        error_log('[EduSolve CN22] Insert AIInteractions failed: ' . $e->getMessage());
        return false;
    }
}