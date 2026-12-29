<?php

namespace Loxo\LaravelApi\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Config;
use Loxo\LaravelApi\Contracts\LoxoApiInterface;
use Loxo\LaravelApi\Exceptions\ConfigurationException;
use Loxo\LaravelApi\Exceptions\LoxoApiException;

class LoxoApiService implements LoxoApiInterface
{
    protected Client $client;
    protected string $baseUrl;
    protected string $apiKey;
    protected string $domain;
    protected string $agencySlug;

    public function __construct()
    {
        $this->validateConfiguration();
        $this->initializeClient();
    }

    /**
     * Validate that all required configuration is present
     *
     * @throws ConfigurationException
     */
    protected function validateConfiguration(): void
    {
        $domain = Config::get('loxo.domain');
        $agencySlug = Config::get('loxo.agency_slug');
        $apiKey = Config::get('loxo.api_key');

        if (empty($domain)) {
            throw new ConfigurationException('Loxo domain is not configured');
        }

        if (empty($agencySlug)) {
            throw new ConfigurationException('Loxo agency slug is not configured');
        }

        if (empty($apiKey)) {
            throw new ConfigurationException('Loxo API key is not configured');
        }

        $this->domain = $domain;
        $this->agencySlug = $agencySlug;
        $this->apiKey = $apiKey;

        $this->baseUrl = str_replace(
            ['{domain}', '{agency_slug}'],
            [$this->domain, $this->agencySlug],
            Config::get('loxo.base_url', 'https://{domain}/api/{agency_slug}')
        );
    }

    /**
     * Initialize the HTTP client
     */
    protected function initializeClient(): void
    {
        $this->client = new Client([
            'base_uri' => $this->baseUrl . '/',
            'timeout' => Config::get('loxo.timeout', 30),
            'headers' => [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ],
        ]);
    }

    /**
     * Get activity types for the agency
     *
     * @param array $params Query parameters (workflow_id, show_hidden)
     * @return array
     * @throws LoxoApiException
     */
    public function getActivityTypes(array $params = []): array
    {
        return $this->get('activity_types', $params);
    }

    /**
     * Get address types for the agency
     *
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getAddressTypes(array $params = []): array
    {
        return $this->get('address_types', $params);
    }

    /**
     * Get bonus payment types for the agency
     *
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getBonusPaymentTypes(array $params = []): array
    {
        return $this->get('bonus_payment_types', $params);
    }

    /**
     * Get bonus types for the agency
     *
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getBonusTypes(array $params = []): array
    {
        return $this->get('bonus_types', $params);
    }

    /**
     * Get companies for the agency
     *
     * @param array $params Query parameters:
     *  - scroll_id (string): A cursor used to retrieve the next page of results
     *  - query (string): Search query. Supports Lucene query syntax
     *  - company_type_id (int): Filter by company type ID
     *  - list_id (int): Filter by list ID
     *  - company_global_status_id (int): Filter by company global status ID
     *  - fields (object): Fields to include in response
     * @return array
     * @throws LoxoApiException
     */
    public function getCompanies(array $params = []): array
    {
        return $this->get('companies', $params);
    }

    /**
     * Create a new company in the agency
     *
     * @param array $companyData Company data:
     *  - company[name] (string): Company name
     *  - company[url] (string): Company website URL
     *  - company[description] (string): Company description
     *  - company[culture] (string): Company culture description
     *  - company[blocked] (bool): Whether company is blocked
     *  - company[blocked_until] (string): Timestamp until blocked
     *  - company[fee] (float): Fee amount
     *  - company[fee_type_id] (int): Fee type ID
     *  - company[company_type_id] (int): Company type ID
     *  - company[owner_email] (string): Owner email address
     *  - company[company_global_status_id] (int): Company global status ID
     *  - company[emails] (array): Array of email addresses
     *  - company[phones] (array): Array of phone numbers
     *  - company[addresses] (array): Array of address objects
     *  - company[$dynamic_field_key] (string): Custom field values
     *  - company[$hierarchy_dynamic_field_key] (array): Custom hierarchy field values
     * @return array
     * @throws LoxoApiException
     */
    public function createCompany(array $companyData): array
    {
        // Use postForm instead of post to send form-encoded data as expected by Loxo API
        return $this->postForm('companies', $companyData);
    }

    /**
     * Get workflows for the agency
     *
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getWorkflows(array $params = []): array
    {
        return $this->get('workflows', $params);
    }

    /**
     * Get workflow stages for the agency
     *
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getWorkflowStages(array $params = []): array
    {
        return $this->get('workflow_stages', $params);
    }

    /**
     * Get veteran statuses for the agency
     *
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getVeteranStatuses(array $params = []): array
    {
        return $this->get('veteran_statuses', $params);
    }

    /**
     * Get webhooks for the agency
     *
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getWebhooks(array $params = []): array
    {
        return $this->get('webhooks', $params);
    }

    /**
     * Get a specific webhook by ID
     *
     * @param int $id Webhook ID
     * @return array
     * @throws LoxoApiException
     */
    public function getWebhook(int $id): array
    {
        return $this->get("webhooks/{$id}");
    }

    /**
     * Create a new webhook in the agency
     *
     * @param array $webhookData Webhook data:
     *  - webhook[item_type] (string): Type of item to watch (candidate, company, deal, job, person_education_profile, person_event, person_job_profile, person, placement_split, placement)
     *  - webhook[action] (string): Action to watch for (create, update, destroy)
     *  - webhook[endpoint_url] (string): URL to send webhook notifications to
     * @return array
     * @throws LoxoApiException
     */
    public function createWebhook(array $webhookData): array
    {
        // Use postForm instead of post to send form-encoded data as expected by Loxo API
        return $this->postForm('webhooks', $webhookData);
    }

    /**
     * Update an existing webhook
     *
     * @param int $id Webhook ID
     * @param array $webhookData Webhook data:
     *  - webhook[item_type] (string): Type of item to watch (candidate, company, deal, job, person_education_profile, person_event, person_job_profile, person, placement_split, placement)
     *  - webhook[action] (string): Action to watch for (create, update, destroy)
     *  - webhook[endpoint_url] (string): URL to send webhook notifications to
     * @return array
     * @throws LoxoApiException
     */
    public function updateWebhook(int $id, array $webhookData): array
    {
        // Use putForm instead of put to send form-encoded data as expected by Loxo API
        return $this->putForm("webhooks/{$id}", $webhookData);
    }

    /**
     * Delete a webhook
     *
     * @param int $id Webhook ID
     * @return array
     * @throws LoxoApiException
     */
    public function deleteWebhook(int $id): array
    {
        return $this->delete("webhooks/{$id}");
    }

    /**
     * Get users for the agency
     *
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getUsers(array $params = []): array
    {
        return $this->get('users', $params);
    }

    /**
     * Get person events for the agency
     *
     * @param array $params Query parameters:
     *  - scroll_id (string): A cursor used to retrieve the next page of results
     *  - query (string): Search query. Supports Lucene query syntax
     *  - per_page (int): Number of results to return in each page
     *  - page (int): Page number to return. Starting at 1
     *  - activity_type_ids (array): Array of activity type IDs to filter by
     *  - created_by_ids (array): Array of user IDs who created events
     *  - job_ids (array): Array of job IDs to filter by
     *  - created_at_sort (string): Sort by created_at
     *  - person_id (int): Filter by person ID
     *  - company_id (int): Filter by company ID
     *  - created_at_start (string): Filter events created after this date
     *  - created_at_end (string): Filter events created before this date
     *  - before (string): Filter events before this date
     *  - after (string): Filter events after this date
     *  - serialization_set (string): Serialization set
     * @return array
     * @throws LoxoApiException
     */
    public function getPersonEvents(array $params = []): array
    {
        return $this->get('person_events', $params);
    }

    /**
     * Create a new person event in the agency
     *
     * @param array $personEventData Person event data:
     *  - person_event[activity_type_id] (int): Activity type ID
     *  - person_event[person_id] (int): Person ID
     *  - person_event[job_id] (int): Job ID (optional)
     *  - person_event[company_id] (int): Company ID (optional)
     *  - person_event[notes] (string): Event notes
     *  - person_event[pinned] (bool): Whether event is pinned
     *  - person_event[dragged_and_dropped] (bool): Whether event was dragged and dropped
     *  - person_event[created_at] (string): Date the entity was created
     *  - person_event[created_by_id] (int): ID of the user who created this entity
     *  - person_event[updated_at] (string): Date the entity was updated
     *  - person_event[updated_by_id] (int): ID of the user who updated this entity
     * @return array
     * @throws LoxoApiException
     */
    public function createPersonEvent(array $personEventData): array
    {
        // Use postForm instead of post to send form-encoded data as expected by Loxo API
        return $this->postForm('person_events', $personEventData);
    }

    /**
     * Get candidates for a specific job
     *
     * @param int $jobId Job ID
     * @param array $params Query parameters:
     *  - per_page (int): Number of results to return in each page
     *  - scroll_id (string): A cursor used to retrieve the next page of results
     *  - query (string): Search query. Supports Lucene query syntax
     *  - activity_type_id (int): Filter by activity type ID
     *  - person_id (int): Filter by person ID
     * @return array
     * @throws LoxoApiException
     */
    public function getJobCandidates(int $jobId, array $params = []): array
    {
        return $this->get("jobs/{$jobId}/candidates", $params);
    }

    /**
     * Get a specific candidate for a specific job
     *
     * @param int $jobId Job ID
     * @param int $candidateId Candidate ID
     * @param array $params Query parameters:
     *  - job_id (int): Job ID (optional, for additional context)
     *  - id (int): Candidate ID (optional, for additional context)
     * @return array
     * @throws LoxoApiException
     */
    public function getJobCandidate(int $jobId, int $candidateId, array $params = []): array
    {
        return $this->get("jobs/{$jobId}/candidates/{$candidateId}", $params);
    }

    /**
     * Update a specific candidate for a specific job
     *
     * @param int $jobId Job ID
     * @param int $candidateId Candidate ID
     * @param array $candidateData Candidate data for update:
     *  - highlights (string): Candidate highlights or notes
     * @return array
     * @throws LoxoApiException
     */
    public function updateJobCandidate(int $jobId, int $candidateId, array $candidateData): array
    {
        // Use putForm instead of put to send form-encoded data as expected by Loxo API
        return $this->putForm("jobs/{$jobId}/candidates/{$candidateId}", $candidateData);
    }

    /**
     * Get jobs for the agency
     *
     * @param array $params Query parameters:
     *  - per_page (int): Number of results to return in each page
     *  - page (int): Page number to return. Starting at 1
     *  - query (string): Search query. Supports Lucene query syntax
     *  - include_related_agencies (bool): Include results from related agencies
     *  - published_at_sort (string): Sort by published_at
     *  - rank_sort (string): Sort by rank
     *  - updated_at_sort (string): Sort by updated_at
     *  - location_sort (string): Sort by location
     *  - job_title_sort (string): Sort by title
     *  - published (bool): Filter by published status
     *  - job_status_id (int): Filter by job status ID
     *  - job_status_ids (array): Filter by multiple job status IDs
     *  - job_type_id (int): Filter by job type ID
     *  - country_id (int): Filter by country ID
     *  - state_id (int): Filter by state ID
     *  - city (string): Filter by city
     *  - job_category_ids (array): Filter by job category IDs
     *  - owned_by_ids (array): Filter by job owner IDs
     *  - status (string): Filter by status
     *  - job_type (string): Filter by job type
     *  - remote_work_allowed (bool): Filter by remote work allowed
     *  - serialization_set (string): Serialization set
     * @return array
     * @throws LoxoApiException
     */
    public function getJobs(array $params = []): array
    {
        return $this->get('jobs', $params);
    }

    /**
     * Create a new job in the agency
     *
     * @param array $jobData Job data:
     *  - job[active] (bool): Whether the job is active
     *  - job[address] (string): Job address
     *  - job[city] (string): Job city
     *  - job[company_hidden] (bool): Whether the company should be hidden
     *  - job[company_id] (int): Company ID
     *  - job[country_id] (int): Country ID
     *  - job[description] (string): Job description
     *  - job[internal_notes] (string): Internal notes about the job
     *  - job[job_category_ids] (array): Array of job category IDs
     *  - job[job_status_id] (int): Job status ID
     *  - job[job_type_id] (int): Job type ID
     *  - job[owner_emails] (array): Array of owner email addresses
     *  - job[published] (bool): Whether the job is published
     *  - job[published_at] (string): Date-time when job was published
     *  - job[raw_company_name] (string): Raw company name
     *  - job[salary] (string): Salary information
     *  - job[state_id] (int): State ID
     *  - job[title] (string): Job title
     *  - job[published_name] (string): Public title of the job, will use title if not specified
     *  - job[zip] (string): ZIP code
     *  - job[published_end_date] (string): Date-time when job publishing ends
     *  - job[remote_work_allowed] (bool): Whether remote work is allowed
     *  - job[$dynamic_field_key] (string): Custom field values
     *  - job[$hierarchy_dynamic_field_key] (array): Custom hierarchy field values
     * @return array
     * @throws LoxoApiException
     */
    public function createJob(array $jobData): array
    {
        // Use postForm instead of post to send form-encoded data as expected by Loxo API
        return $this->postForm('jobs', $jobData);
    }

    /**
     * Get people (candidates) for the agency
     *
     * @param array $params Query parameters:
     *  - scroll_id (string): A cursor used to retrieve the next page of results
     *  - per_page (int): Number of results to return in each page
     *  - query (string): Search query. Supports Lucene query syntax
     *  - include_related_agencies (bool): Include results from related agencies
     *  - include_ids (array): Array of person IDs to include
     *  - exclude_ids (array): Array of person IDs to exclude
     *  - person_global_status_id (int): Filter by person global status ID
     *  - active_job_stage_id (int): Filter by active job stage ID
     *  - active_workflow_stage_id (int): Filter by active workflow stage ID
     *  - person_type_id (int): Filter by person type ID
     *  - list_id (int): Filter by list ID
     *  - created_at_sort (string): Sort by created_at
     *  - updated_at_sort (string): Sort by updated_at
     *  - serialization_set (string): Serialization set
     *  - fields (object): Fields to include in response
     * @return array
     * @throws LoxoApiException
     */
    public function getPeople(array $params = []): array
    {
        return $this->get('people', $params);
    }

    /**
     * Create a new person (candidate) in the agency
     *
     * @param array $personData Person data:
     *  - person[profile_picture] (file): Profile picture of the person
     *  - person[name] (string): Full name
     *  - person[description] (string): Description
     *  - person[location] (string): Location
     *  - person[address] (string): Address
     *  - person[city] (string): City
     *  - person[state] (string): State
     *  - person[zip] (string): ZIP code
     *  - person[country] (string): Country
     *  - person[person_global_status_id] (int): Global status ID
     *  - person[source_type_id] (int): Source type ID
     *  - person[blocked] (bool): Whether person is blocked
     *  - person[blocked_until] (string): Timestamp until blocked
     *  - person[title] (string): Current job title
     *  - person[company] (string): Current company
     *  - person[email] (string): Email address
     *  - person[emails] (array): Array of email objects
     *  - person[phone] (string): Phone number
     *  - person[phones] (array): Array of phone objects
     *  - person[data_sources] (array): Array of data source objects
     *  - person[linkedin_url] (string): LinkedIn profile URL
     *  - person[website] (string): Website URL
     *  - person[resume] (file): Resume file
     *  - person[resume_skip_parse] (bool): Skip resume parsing
     *  - person[document] (file): Additional documents
     *  - person[all_raw_tags] (array): Array of tags
     *  - person[person_type_id] (int): Person type ID
     *  - person[candidates] (array): Array of candidate objects
     *  - person[list_ids] (array): Array of list IDs
     *  - person[diversity_type_ids] (array): Array of diversity type IDs
     *  - person[compensation] (float): Compensation amount
     *  - person[compensation_notes] (string): Compensation notes
     *  - person[salary] (float): Salary amount
     *  - person[salary_type_id] (int): Salary type ID
     *  - person[compensation_currency_id] (int): Currency ID
     *  - person[bonus] (int): Bonus amount
     *  - person[bonus_type_id] (int): Bonus type ID
     *  - person[bonus_payment_type_id] (int): Bonus payment type ID
     *  - person[equity] (float): Equity amount
     *  - person[equity_type_id] (int): Equity type ID
     *  - person[owned_by_id] (int): Owner user ID
     *  - person[$dynamic_field_key] (string): Custom field values
     *  - person[$hierarchy_dynamic_field_key] (array): Custom hierarchy field values
     * @return array
     * @throws LoxoApiException
     */
    public function createPerson(array $personData): array
    {
        // Use postForm instead of post to send form-encoded data as expected by Loxo API
        return $this->postForm('people', $personData);
    }

    /**
     * Get a specific person by ID
     *
     * @param int $id Person ID
     * @return array
     * @throws LoxoApiException
     */
    public function getPerson(int $id): array
    {
        return $this->get("people/{$id}");
    }

    /**
     * Update a specific person by ID
     *
     * @param int $id Person ID
     * @param array $personData Person data for update:
     *  - person[profile_picture] (file): Profile picture of the person
     *  - person[name] (string): Full name
     *  - person[description] (string): Description
     *  - person[location] (string): Location
     *  - person[address] (string): Address
     *  - person[city] (string): City
     *  - person[state] (string): State
     *  - person[zip] (string): ZIP code
     *  - person[country] (string): Country
     *  - person[person_global_status_id] (int): Global status ID
     *  - person[source_type_id] (int): Source type ID
     *  - person[blocked] (bool): Whether person is blocked
     *  - person[blocked_until] (string): Timestamp until blocked
     *  - person[title] (string): Current job title
     *  - person[company] (string): Current company
     *  - person[email] (string): Email address
     *  - person[emails] (array): Array of email objects
     *  - person[phone] (string): Phone number
     *  - person[phones] (array): Array of phone objects
     *  - person[data_sources] (array): Array of data source objects
     *  - person[linkedin_url] (string): LinkedIn profile URL
     *  - person[website] (string): Website URL
     *  - person[resume] (file): Resume file
     *  - person[resume_skip_parse] (bool): Skip resume parsing
     *  - person[document] (file): Additional documents
     *  - person[all_raw_tags] (array): Array of tags
     *  - person[person_type_id] (int): Person type ID
     *  - person[candidates] (array): Array of candidate objects
     *  - person[list_ids] (array): Array of list IDs
     *  - person[diversity_type_ids] (array): Array of diversity type IDs
     *  - person[compensation] (float): Compensation amount
     *  - person[compensation_notes] (string): Compensation notes
     *  - person[salary] (float): Salary amount
     *  - person[salary_type_id] (int): Salary type ID
     *  - person[compensation_currency_id] (int): Currency ID
     *  - person[bonus] (int): Bonus amount
     *  - person[bonus_type_id] (int): Bonus type ID
     *  - person[bonus_payment_type_id] (int): Bonus payment type ID
     *  - person[equity] (float): Equity amount
     *  - person[equity_type_id] (int): Equity type ID
     *  - person[owned_by_id] (int): Owner user ID
     *  - person[$dynamic_field_key] (string): Custom field values
     *  - person[$hierarchy_dynamic_field_key] (array): Custom hierarchy field values
     * @return array
     * @throws LoxoApiException
     */
    public function updatePerson(int $id, array $personData): array
    {
        // Use putForm instead of put to send form-encoded data as expected by Loxo API
        return $this->putForm("people/{$id}", $personData);
    }

    /**
     * Apply to a specific job as a candidate
     *
     * @param int $jobId Job ID to apply to
     * @param array $applicationData Application data:
     *  - email (string, required): Email of applying candidate. Will lookup existing people
     *  - name (string, required): Name of applying candidate
     *  - phone (string, required): Phone number of applying candidate
     *  - linkedin (string): LinkedIn profile URL of applying candidate
     *  - resume (file|resource, required): Resume file resource or path to file
     *  - work_authorization (bool): Work authorization status
     *  - requires_visa (bool): Whether candidate requires visa
     *  - gender_ids (array): Array of gender IDs
     *  - ethnicity_ids (array): Array of ethnicity IDs
     *  - veteran_status_id (int): Veteran status ID
     *  - pronoun_id (int): Pronoun ID
     *  - other_pronoun (string): Other pronoun if not in list
     *  - disability_status_id (int): Disability status ID
     *  - form_template_id (int): Form template ID
     *  - source_type_id (int): Source type ID
     * @return array
     * @throws LoxoApiException
     */
    public function applyToJob(int $jobId, array $applicationData): array
    {
        // Convert application data to multipart format
        $multipartData = [];

        foreach ($applicationData as $key => $value) {
            if ($key === 'resume') {
                // Handle resume file
                if (is_resource($value)) {
                    $multipartData[] = ['name' => $key, 'contents' => $value, 'filename' => 'resume.pdf'];
                } elseif (is_string($value) && file_exists($value)) {
                    $multipartData[] = ['name' => $key, 'contents' => fopen($value, 'r'), 'filename' => basename($value)];
                } else {
                    throw new \InvalidArgumentException('Resume must be a file resource or valid file path');
                }
            } else {
                // Handle regular form fields
                if (is_array($value)) {
                    // Handle array values (like gender_ids, ethnicity_ids)
                    foreach ($value as $arrayValue) {
                        $multipartData[] = ['name' => $key . '[]', 'contents' => (string) $arrayValue];
                    }
                } else {
                    $multipartData[] = ['name' => $key, 'contents' => (string) $value];
                }
            }
        }

        return $this->postMultipart("jobs/{$jobId}/apply", $multipartData);
    }

    /**
     * Get education profiles for a specific person
     *
     * @param int $personId Person ID
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getPersonEducationProfiles(int $personId, array $params = []): array
    {
        return $this->get("people/{$personId}/education_profiles", $params);
    }

    /**
     * Create a new education profile for a specific person
     *
     * @param int $personId Person ID
     * @param array $educationData Education profile data:
     *  - degree (string): Degree obtained
     *  - school (string): School name
     *  - month (int): Graduation month
     *  - year (int): Graduation year
     *  - education_type_id (int): Education type ID
     *  - description (string): Description of education
     * @return array
     * @throws LoxoApiException
     */
    public function createPersonEducationProfile(int $personId, array $educationData): array
    {
        // Use postForm instead of post to send form-encoded data as expected by Loxo API
        return $this->postForm("people/{$personId}/education_profiles", $educationData);
    }

    /**
     * Get SMS messages for the agency
     *
     * @param array $params Query parameters:
     *  - scroll_id (string): A cursor used to retrieve the next page of results
     *  - per_page (int): Number of results to return in each page
     *  - created_at_start (string): Filter SMS messages created after this date
     *  - created_at_end (string): Filter SMS messages created before this date
     * @return array
     * @throws LoxoApiException
     */
    public function getSms(array $params = []): array
    {
        return $this->get('sms', $params);
    }

    /**
     * Create a new SMS message in the agency
     *
     * @param array $smsData SMS message data:
     *  - block_override (bool): Override blocking settings
     *  - from_number (string, required): Phone number to send from
     *  - body (string, required): SMS message content
     *  - job_id (int): Unique identifier for associated job
     *  - person_id (int): Unique identifier for associated person
     *  - target_send_time (string): Scheduled send time
     *  - to_number (string, required): Phone number to send to
     * @return array
     * @throws LoxoApiException
     */
    public function createSms(array $smsData): array
    {
        // Use postForm instead of post to send form-encoded data as expected by Loxo API
        return $this->postForm('sms', $smsData);
    }

    /**
     * Get a specific SMS message by ID
     *
     * @param int $id SMS message ID
     * @return array
     * @throws LoxoApiException
     */
    public function getSmsById(int $id): array
    {
        return $this->get("sms/{$id}");
    }

    /**
     * Get seniority levels for the agency
     *
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getSeniorityLevels(array $params = []): array
    {
        return $this->get('seniority_levels', $params);
    }

    /**
     * Get scorecard visibility types for the agency
     *
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getScorecardVisibilityTypes(array $params = []): array
    {
        return $this->get('scorecards/scorecard_visibility_types', $params);
    }

    /**
     * Get scorecard types for the agency
     *
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getScorecardTypes(array $params = []): array
    {
        return $this->get('scorecards/scorecard_types', $params);
    }

    /**
     * Get pronouns for the agency
     *
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getPronouns(array $params = []): array
    {
        return $this->get('pronouns', $params);
    }

    /**
     * Get phone types for the agency
     *
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getPhoneTypes(array $params = []): array
    {
        return $this->get('phone_types', $params);
    }

    /**
     * Get person types for the agency
     *
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getPersonTypes(array $params = []): array
    {
        return $this->get('person_types', $params);
    }

    /**
     * Get person share field types for the agency
     *
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getPersonShareFieldTypes(array $params = []): array
    {
        return $this->get('person_share_field_types', $params);
    }

    /**
     * Get person lists for the agency
     *
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getPersonLists(array $params = []): array
    {
        return $this->get('person_lists', $params);
    }

    /**
     * Get merges for the agency
     *
     * @param array $params Query parameters:
     *  - scroll_id (string): A cursor used to retrieve the next page of results
     *  - per_page (int): Number of results to return in each page
     *  - item_type (string): Filter by item type
     *  - item_ids (array): Array of item IDs to filter by
     *  - created_before (string): Timestamp before which the merge was created
     *  - created_after (string): Timestamp after which the merge was created
     * @return array
     * @throws LoxoApiException
     */
    public function getMerges(array $params = []): array
    {
        return $this->get('merges', $params);
    }

    /**
     * Get question types for the agency
     *
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getQuestionTypes(array $params = []): array
    {
        return $this->get('question_types', $params);
    }

    /**
     * Get social profile types for the agency
     *
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getSocialProfileTypes(array $params = []): array
    {
        return $this->get('social_profile_types', $params);
    }

    /**
     * Get education types for the agency
     *
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getEducationTypes(array $params = []): array
    {
        return $this->get('education_types', $params);
    }

    /**
     * Get genders for the agency
     *
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getGenders(array $params = []): array
    {
        return $this->get('genders', $params);
    }

    /**
     * Get ethnicities for the agency
     *
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getEthnicities(array $params = []): array
    {
        return $this->get('ethnicities', $params);
    }

    /**
     * Get diversity types for the agency
     *
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getDiversityTypes(array $params = []): array
    {
        return $this->get('diversity_types', $params);
    }

    /**
     * Get fee types for the agency
     *
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getFeeTypes(array $params = []): array
    {
        return $this->get('fee_types', $params);
    }

    /**
     * Get equity types for the agency
     *
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getEquityTypes(array $params = []): array
    {
        return $this->get('equity_types', $params);
    }

    /**
     * Get compensation types for the agency
     *
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getCompensationTypes(array $params = []): array
    {
        return $this->get('compensation_types', $params);
    }

    /**
     * Get email types for the agency
     *
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getEmailTypes(array $params = []): array
    {
        return $this->get('email_types', $params);
    }

    /**
     * Get email tracking data for the agency
     *
     * @param array $params Query parameters:
     *  - scroll_id (string): A cursor used to retrieve the next page of results
     *  - per_page (int): Number of results to return in each page
     *  - person_ids (array): Array of person IDs receiving the emails
     *  - created_at_start (string): Filter emails created after this date
     *  - created_at_end (string): Filter emails created before this date
     * @return array
     * @throws LoxoApiException
     */
    public function getEmailTracking(array $params = []): array
    {
        return $this->get('email_tracking', $params);
    }

    /**
     * Get disability statuses for the agency
     *
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getDisabilityStatuses(array $params = []): array
    {
        return $this->get('disability_statuses', $params);
    }

    /**
     * Get countries for the agency
     *
     * @param array $params Query parameters:
     *  - per_page (int): Number of results to return in each page
     *  - page (int): Page number to return. Starting at 1
     *  - query (string): Search query. Supports Lucene query syntax
     * @return array
     * @throws LoxoApiException
     */
    public function getCountries(array $params = []): array
    {
        return $this->get('countries', $params);
    }

    /**
     * Get states for a specific country
     *
     * @param int $countryId Country ID
     * @param array $params Query parameters:
     *  - page (int): Page number to return. Starting at 1
     *  - per_page (int): Number of results to return in each page
     *  - query (string): Search query. Supports Lucene query syntax
     *  - country_id (int): Unique identifier for the country
     * @return array
     * @throws LoxoApiException
     */
    public function getStates(int $countryId, array $params = []): array
    {
        return $this->get("countries/{$countryId}/states", $params);
    }

    /**
     * Get cities for a specific country and state
     *
     * @param int $countryId Country ID
     * @param int $stateId State ID
     * @param array $params Query parameters:
     *  - scroll_id (string): A cursor used to retrieve the next page of results
     *  - per_page (int): Number of results to return in each page
     *  - country_id (int): Unique identifier for the country
     *  - state_id (int): Unique identifier for the state
     * @return array
     * @throws LoxoApiException
     */
    public function getCities(int $countryId, int $stateId, array $params = []): array
    {
        return $this->get("countries/{$countryId}/states/{$stateId}/cities", $params);
    }

    /**
     * Get currencies for the agency
     *
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getCurrencies(array $params = []): array
    {
        return $this->get('currencies', $params);
    }

    /**
     * Get company global statuses for the agency
     *
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getCompanyGlobalStatuses(array $params = []): array
    {
        return $this->get('company_global_statuses', $params);
    }

    /**
     * Get company types for the agency
     *
     * @param array $params Query parameters
     * @return array
     * @throws LoxoApiException
     */
    public function getCompanyTypes(array $params = []): array
    {
        return $this->get('company_types', $params);
    }

    /**
     * Make a GET request to the Loxo API
     *
     * @param string $endpoint
     * @param array $params
     * @return array
     * @throws LoxoApiException
     */
    public function get(string $endpoint, array $params = []): array
    {
        return $this->makeRequest('GET', $endpoint, ['query' => $params]);
    }

    /**
     * Make a POST request to the Loxo API
     *
     * @param string $endpoint
     * @param array $data
     * @return array
     * @throws LoxoApiException
     */
    public function post(string $endpoint, array $data = []): array
    {
        return $this->makeRequest('POST', $endpoint, ['json' => $data]);
    }

    /**
     * Make a POST request to the Loxo API with form data
     *
     * @param string $endpoint
     * @param array $data
     * @return array
     * @throws LoxoApiException
     */
    public function postForm(string $endpoint, array $data = []): array
    {
        return $this->makeRequest('POST', $endpoint, ['form_params' => $data]);
    }

    /**
     * Make a POST request to the Loxo API with multipart data
     *
     * @param string $endpoint
     * @param array $multipartData
     * @return array
     * @throws LoxoApiException
     */
    public function postMultipart(string $endpoint, array $multipartData = []): array
    {
        return $this->makeRequest('POST', $endpoint, ['multipart' => $multipartData]);
    }

    /**
     * Make a PUT request to the Loxo API
     *
     * @param string $endpoint
     * @param array $data
     * @return array
     * @throws LoxoApiException
     */
    public function put(string $endpoint, array $data = []): array
    {
        return $this->makeRequest('PUT', $endpoint, ['json' => $data]);
    }

    /**
     * Make a PUT request to the Loxo API with form-encoded data
     *
     * @param string $endpoint
     * @param array $data
     * @return array
     * @throws LoxoApiException
     */
    public function putForm(string $endpoint, array $data = []): array
    {
        return $this->makeRequest('PUT', $endpoint, ['form_params' => $data]);
    }

    /**
     * Make a DELETE request to the Loxo API
     *
     * @param string $endpoint
     * @return array
     * @throws LoxoApiException
     */
    public function delete(string $endpoint): array
    {
        return $this->makeRequest('DELETE', $endpoint);
    }

    /**
     * Make a request to the Loxo API with retry logic
     *
     * @param string $method
     * @param string $endpoint
     * @param array $options
     * @return array
     * @throws LoxoApiException
     */
    protected function makeRequest(string $method, string $endpoint, array $options = []): array
    {
        // A failed POST may already have been processed by Loxo, so sending it again
        // can create a second record or a second SMS. Only the other methods are retried.
        $retryAttempts = strtoupper($method) === 'POST' ? 1 : Config::get('loxo.retry_attempts', 3);
        $retryDelay = Config::get('loxo.retry_delay', 1000);

        for ($attempt = 1; $attempt <= $retryAttempts; $attempt++) {
            try {
                $response = $this->client->request($method, $endpoint, $options);

                $statusCode = $response->getStatusCode();
                $body = $response->getBody()->getContents();
                $data = json_decode($body, true);

                if ($statusCode >= 200 && $statusCode < 300) {
                    return $data ?? [];
                }

                throw new LoxoApiException(
                    "API request failed with status code: {$statusCode}",
                    $statusCode,
                    $data ?? []
                );
            } catch (RequestException $e) {
                $response = $e->getResponse();
                $statusCode = $response ? $response->getStatusCode() : 0;
                $body = $response ? $response->getBody()->getContents() : '';
                $data = json_decode($body, true);

                // Don't retry on client errors (4xx)
                if ($statusCode >= 400 && $statusCode < 500) {
                    throw new LoxoApiException(
                        "API request failed: " . $e->getMessage(),
                        $statusCode,
                        $data ?? []
                    );
                }

                // Retry on server errors (5xx) or network issues
                if ($attempt === $retryAttempts) {
                    throw new LoxoApiException(
                        "API request failed after {$retryAttempts} attempts: " . $e->getMessage(),
                        $statusCode,
                        $data ?? []
                    );
                }

                // Wait before retrying
                usleep($retryDelay * 1000);
            } catch (GuzzleException $e) {
                if ($attempt === $retryAttempts) {
                    throw new LoxoApiException(
                        "API request failed: " . $e->getMessage(),
                        0,
                        []
                    );
                }

                // Wait before retrying
                usleep($retryDelay * 1000);
            }
        }

        // This should never be reached, but just in case
        throw new LoxoApiException('Unexpected error occurred during API request');
    }

    /**
     * Get the base URL for the API
     *
     * @return string
     */
    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    /**
     * Get the agency slug
     *
     * @return string
     */
    public function getAgencySlug(): string
    {
        return $this->agencySlug;
    }

    /**
     * Get the domain
     *
     * @return string
     */
    public function getDomain(): string
    {
        return $this->domain;
    }
}
