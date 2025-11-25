<?php

namespace App\Database\Connectors;

use Illuminate\Database\Connectors\PostgresConnector;

class NeonPostgresConnector extends PostgresConnector
{
    /**
     * Get the PDO connection options.
     *
     * @param  array  $config
     * @return array
     */
    public function getOptions(array $config)
    {
        // Ensure options is always an array
        $options = $config['options'] ?? [];
        if (!is_array($options)) {
            $options = [];
        }
        
        // Remove endpoint_id from config to avoid it being treated as an option
        $cleanConfig = $config;
        unset($cleanConfig['endpoint_id']);
        $cleanConfig['options'] = $options;
        
        return parent::getOptions($cleanConfig);
    }

    /**
     * Create a DSN string from a configuration.
     *
     * @param  array  $config
     * @return string
     */
    protected function getDsn(array $config)
    {
        // Build DSN manually to properly include endpoint ID
        extract($config, EXTR_SKIP);
        
        $host = isset($host) ? "host={$host};" : '';
        $database = $connect_via_database ?? $database ?? '';
        $port = $connect_via_port ?? $port ?? null;

        $dsn = "pgsql:{$host}dbname={$database}";
        
        if (! is_null($port)) {
            $dsn .= ";port={$port}";
        }
        
        if (isset($charset)) {
            $dsn .= ";client_encoding={$charset}";
        }
        
        if (isset($application_name)) {
            $dsn .= ";application_name='".str_replace("'", "\'", $application_name)."'";
        }
        
        // Add Neon endpoint ID BEFORE SSL options to avoid parsing issues
        // Neon requires it in the format: options='endpoint=<endpoint-id>'
        // We'll add it as a semicolon parameter, not a query parameter
        if (isset($config['endpoint_id']) && !empty($config['endpoint_id'])) {
            $endpointId = $config['endpoint_id'];
            // Add as a connection parameter (Neon accepts this format)
            $dsn .= ";options='endpoint={$endpointId}'";
        }
        
        // Add SSL options (this adds sslmode as a semicolon parameter)
        $dsn = $this->addSslOptions($dsn, $config);
        
        return $dsn;
    }
}

