<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;

/**
 * @OA\Info(
 *     version="1.0.0",
 *     title="LucerumRx API Documentation",
 *     description="API documentation for LucerumRx application with WebSocket support. The Species and Strains endpoints emit real-time WebSocket events through the 'genInf_channel' with the format specified in the WebSocketEvent schema.",
 *     @OA\Contact(
 *         email="support@lucerumrx.com",
 *         name="LucerumRx Support"
 *     ),
 *     @OA\License(
 *         name="MIT",
 *         url="https://opensource.org/licenses/MIT"
 *     )
 * )
 *
 * @OA\Server(
 *     url=L5_SWAGGER_CONST_HOST,
 *     description="LucerumRx API Server"
 * )
 *
 * @OA\Tag(
 *     name="Species",
 *     description="Endpoints for species management with WebSocket support"
 * )
 *
 * @OA\Tag(
 *     name="Strains",
 *     description="Endpoints for strain management with WebSocket support"
 * )
 *
 * @OA\Tag(
 *     name="Analysis",
 *     description="Endpoints for analysis management"
 * )
 *
 * @OA\Tag(
 *     name="Companies",
 *     description="Endpoints for company management"
 * )
 *
 * @OA\Tag(
 *     name="Compounds",
 *     description="Endpoints for compound management with WebSocket support"
 * )
 *
 * @OA\Tag(
 *     name="Studies",
 *     description="Endpoints for study management with WebSocket support"
 * )
 *
 * @OA\Tag(
 *     name="Subjects",
 *     description="Endpoints for subject management"
 * )
 *
 * @OA\Tag(
 *     name="EEG",
 *     description="Endpoints for EEG data management"
 * )
 *
 * @OA\Tag(
 *     name="Dosages",
 *     description="Endpoints for dosage management"
 * )
 *
 * @OA\Tag(
 *     name="DoseRoutes",
 *     description="Endpoints for dose route management"
 * )
 *
 * @OA\Tag(
 *     name="LevelUnits",
 *     description="Endpoints for level unit management"
 * )
 *
 * @OA\Tag(
 *     name="ExperimentalConditions",
 *     description="Endpoints for experimental condition management with WebSocket support"
 * )
 *
 * @OA\Tag(
 *     name="Groups",
 *     description="Endpoints for group management"
 * )
 *
 * @OA\Tag(
 *     name="Targets",
 *     description="Endpoints for target management"
 * )
 *
 * @OA\Tag(
 *     name="TimePoints",
 *     description="Endpoints for time point management"
 * )
 *
 * @OA\Tag(
 *     name="TargetClasses",
 *     description="Endpoints for target class management"
 * )
 *
 * @OA\Tag(
 *     name="TargetActivities",
 *     description="Endpoints for target activity management"
 * )
 *
 * @OA\Tag(
 *     name="InvestigationTypes",
 *     description="Endpoints for investigation type management"
 * )
 *
 * @OA\Tag(
 *     name="StudyTypes",
 *     description="Endpoints for study type management"
 * )
 *
 * @OA\Tag(
 *     name="StudyDesigns",
 *     description="Endpoints for study design management"
 * )
 *
 * @OA\Tag(
 *     name="DataTypes",
 *     description="Endpoints for data type management"
 * )
 *
 * @OA\Tag(
 *     name="BrainSignalsDataTypes",
 *     description="Endpoints for brain signals data type management"
 * )
 *
 * @OA\Tag(
 *     name="Biosignals",
 *     description="Endpoints for biosignal management"
 * )
 *
 * @OA\Tag(
 *     name="SubjectAnalyses",
 *     description="Endpoints for subject analysis management"
 * )
 *
 * @OA\Tag(
 *     name="ResultFiles",
 *     description="Endpoints for result files management"
 * )
 *
 * @OA\Tag(
 *     name="GeneticallyModifiedTypes",
 *     description="Endpoints for genetically modified types management"
 * )
 *
 * @OA\Tag(
 *     name="Emails",
 *     description="Endpoints for email management and verification"
 * )
 *
 * @OA\Tag(
 *     name="Employees",
 *     description="Endpoints for employee management"
 * )
 *
 * @OA\Tag(
 *     name="EffectonSleeps",
 *     description="Endpoints for effect on sleep management"
 * )
 *
 * @OA\Tag(
 *     name="CompoundSubclasses",
 *     description="Endpoints for compound subclass management"
 * )
 *
 * @OA\Tag(
 *     name="CompoundClasses",
 *     description="Endpoints for compound class management"
 * )
 *
 * @OA\Tag(
 *     name="Users",
 *     description="Endpoints for user management and authentication"
 * )
 *
 * @OA\Tag(
 *     name="WebSocket",
 *     description="Information about real-time WebSocket events"
 * )
 *
 * @OA\Schema(
 *     schema="WebSocketEvent",
 *     description="WebSocket event format for species and strains",
 *     @OA\Property(
 *         property="Operacion",
 *         type="string",
 *         enum={"CREATE", "UPDATE", "DELETE"},
 *         description="Type of operation performed"
 *     ),
 *     @OA\Property(
 *         property="Modelo",
 *         type="string",
 *         enum={"Specie", "Strain"},
 *         description="Model affected by the operation"
 *     ),
 *     @OA\Property(
 *         property="Data",
 *         type="object",
 *         description="Model data (complete for CREATE/UPDATE, only ID for DELETE)"
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="PaginationParams",
 *     description="Standard pagination parameters",
 *     @OA\Property(
 *         property="page",
 *         type="integer",
 *         description="Page number",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="per_page",
 *         type="integer",
 *         description="Items per page",
 *         example=15
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="ErrorResponse",
 *     description="Standard error response format",
 *     @OA\Property(
 *         property="success",
 *         type="boolean",
 *         example=false
 *     ),
 *     @OA\Property(
 *         property="message",
 *         type="string",
 *         example="Error message"
 *     ),
 *     @OA\Property(
 *         property="error",
 *         type="string",
 *         example="Detailed error information"
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="SuccessResponse",
 *     description="Standard success response format",
 *     @OA\Property(
 *         property="success",
 *         type="boolean",
 *         example=true
 *     ),
 *     @OA\Property(
 *         property="message",
 *         type="string",
 *         example="Operation completed successfully"
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="Specie",
 *     description="Species Model",
 *     @OA\Property(
 *         property="id",
 *         type="integer",
 *         description="Unique species ID",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="name",
 *         type="string",
 *         description="Species name",
 *         example="Homo sapiens"
 *     ),
 *     @OA\Property(
 *         property="description",
 *         type="string",
 *         description="Species description",
 *         example="Human species"
 *     ),
 *     @OA\Property(
 *         property="createdby",
 *         type="integer",
 *         description="ID of user who created the species",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="lastupdatedby",
 *         type="integer",
 *         description="ID of user who last updated the species",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="created_at",
 *         type="string",
 *         format="date-time",
 *         description="Creation date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     ),
 *     @OA\Property(
 *         property="updated_at",
 *         type="string",
 *         format="date-time",
 *         description="Last update date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="Strain",
 *     description="Strain Model",
 *     @OA\Property(
 *         property="id",
 *         type="integer",
 *         description="Unique strain ID",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="name",
 *         type="string",
 *         description="Strain name",
 *         example="C57BL/6"
 *     ),
 *     @OA\Property(
 *         property="description",
 *         type="string",
 *         description="Strain description",
 *         example="Common laboratory mouse strain"
 *     ),
 *     @OA\Property(
 *         property="createdby",
 *         type="integer",
 *         description="ID of user who created the strain",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="lastupdatedby",
 *         type="integer",
 *         description="ID of user who last updated the strain",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="created_at",
 *         type="string",
 *         format="date-time",
 *         description="Creation date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     ),
 *     @OA\Property(
 *         property="updated_at",
 *         type="string",
 *         format="date-time",
 *         description="Last update date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="Company",
 *     description="Company Model",
 *     @OA\Property(
 *         property="id",
 *         type="integer",
 *         description="Unique company ID",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="companyname",
 *         type="string",
 *         description="Company name",
 *         example="Acme Corporation"
 *     ),
 *     @OA\Property(
 *         property="uid",
 *         type="string",
 *         description="Company unique identifier (hashed)",
 *         example="hashed_uid_value"
 *     ),
 *     @OA\Property(
 *         property="countryoforigin",
 *         type="string",
 *         description="Country of origin",
 *         example="United States"
 *     ),
 *     @OA\Property(
 *         property="address",
 *         type="string",
 *         description="Company address",
 *         example="123 Main St, City, State"
 *     ),
 *     @OA\Property(
 *         property="registeringcode",
 *         type="string",
 *         description="Company registration code (hashed)",
 *         example="hashed_registration_code"
 *     ),
 *     @OA\Property(
 *         property="codecreationdate",
 *         type="string",
 *         format="date-time",
 *         description="Code creation date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     ),
 *     @OA\Property(
 *         property="expirydate",
 *         type="string",
 *         format="date",
 *         description="Expiry date",
 *         example="2025-12-31"
 *     ),
 *     @OA\Property(
 *         property="createdby",
 *         type="integer",
 *         description="ID of user who created the company",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="lastupdatedby",
 *         type="integer",
 *         description="ID of user who last updated the company",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="created_at",
 *         type="string",
 *         format="date-time",
 *         description="Creation date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     ),
 *     @OA\Property(
 *         property="updated_at",
 *         type="string",
 *         format="date-time",
 *         description="Last update date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="Compound",
 *     description="Compound Model",
 *     @OA\Property(
 *         property="id",
 *         type="integer",
 *         description="Unique compound ID",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="name",
 *         type="string",
 *         description="Compound name",
 *         example="Compound A"
 *     ),
 *     @OA\Property(
 *         property="effectonsleepid",
 *         type="integer",
 *         description="ID of the effect on sleep",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="compoundclassid",
 *         type="integer",
 *         description="ID of the compound class",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="compoundsubclassid",
 *         type="integer",
 *         description="ID of the compound subclass",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="targetid",
 *         type="integer",
 *         description="ID of the target",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="ownercompany",
 *         type="integer",
 *         description="ID of the owning company",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="targetselectivity",
 *         type="string",
 *         description="Target selectivity",
 *         example="High"
 *     ),
 *     @OA\Property(
 *         property="synonyms",
 *         type="string",
 *         description="Compound synonyms",
 *         example="Alternative names"
 *     ),
 *     @OA\Property(
 *         property="tradenames",
 *         type="string",
 *         description="Trade names",
 *         example="Brand names"
 *     ),
 *     @OA\Property(
 *         property="chemicalstructure",
 *         type="string",
 *         description="Chemical structure",
 *         example="C6H12O6"
 *     ),
 *     @OA\Property(
 *         property="casregistrynumber",
 *         type="string",
 *         description="CAS registry number",
 *         example="50-00-0"
 *     ),
 *     @OA\Property(
 *         property="indication",
 *         type="string",
 *         description="Indication",
 *         example="Treatment indication"
 *     ),
 *     @OA\Property(
 *         property="bioactivity",
 *         type="string",
 *         description="Bioactivity",
 *         example="Active compound"
 *     ),
 *     @OA\Property(
 *         property="description",
 *         type="string",
 *         description="Compound description",
 *         example="Detailed description"
 *     ),
 *     @OA\Property(
 *         property="abusepotential",
 *         type="boolean",
 *         description="Abuse potential",
 *         example=false
 *     ),
 *     @OA\Property(
 *         property="createdby",
 *         type="integer",
 *         description="ID of user who created the compound",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="lastupdatedby",
 *         type="integer",
 *         description="ID of user who last updated the compound",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="created_at",
 *         type="string",
 *         format="date-time",
 *         description="Creation date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     ),
 *     @OA\Property(
 *         property="updated_at",
 *         type="string",
 *         format="date-time",
 *         description="Last update date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="Study",
 *     description="Study Model",
 *     @OA\Property(
 *         property="id",
 *         type="integer",
 *         description="Unique study ID",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="typeid",
 *         type="integer",
 *         description="ID of the study type",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="designid",
 *         type="integer",
 *         description="ID of the study design",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="analysistypeid",
 *         type="array",
 *         description="Array of analysis type IDs",
 *         @OA\Items(type="integer")
 *     ),
 *     @OA\Property(
 *         property="brainsigdatatype",
 *         type="array",
 *         description="Array of brain signal data type IDs",
 *         @OA\Items(type="integer")
 *     ),
 *     @OA\Property(
 *         property="biosignalid",
 *         type="array",
 *         description="Array of biosignal IDs",
 *         @OA\Items(type="integer")
 *     ),
 *     @OA\Property(
 *         property="datatype",
 *         type="string",
 *         description="Data type",
 *         example="ECG"
 *     ),
 *     @OA\Property(
 *         property="valid",
 *         type="boolean",
 *         description="Study validity",
 *         example=true
 *     ),
 *     @OA\Property(
 *         property="datacollectionf",
 *         type="string",
 *         description="Data collection facility",
 *         example="Facility A"
 *     ),
 *     @OA\Property(
 *         property="studyresultstate",
 *         type="integer",
 *         description="Study result state",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="version",
 *         type="integer",
 *         description="Study version",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="configid",
 *         type="integer",
 *         description="ID of the study configuration",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="state",
 *         type="string",
 *         description="Study state",
 *         example="Draft"
 *     ),
 *     @OA\Property(
 *         property="ownercompany",
 *         type="integer",
 *         description="ID of the owning company",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="createdby",
 *         type="integer",
 *         description="ID of user who created the study",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="lastupdatedby",
 *         type="integer",
 *         description="ID of user who last updated the study",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="created_at",
 *         type="string",
 *         format="date-time",
 *         description="Creation date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     ),
 *     @OA\Property(
 *         property="updated_at",
 *         type="string",
 *         format="date-time",
 *         description="Last update date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="Subject",
 *     description="Subject Model",
 *     @OA\Property(
 *         property="id",
 *         type="integer",
 *         description="Unique subject ID",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="studyid",
 *         type="integer",
 *         description="ID of the study",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="speciesid",
 *         type="integer",
 *         description="ID of the species",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="strainid",
 *         type="integer",
 *         description="ID of the strain",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="groupid",
 *         type="integer",
 *         description="ID of the group",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="geneticmodtype",
 *         type="integer",
 *         description="Genetic modification type",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="sex",
 *         type="string",
 *         enum={"M", "F", "O"},
 *         description="Subject sex (M=Male, F=Female, O=Other)",
 *         example="M"
 *     ),
 *     @OA\Property(
 *         property="age",
 *         type="integer",
 *         description="Subject age",
 *         example=25
 *     ),
 *     @OA\Property(
 *         property="ageunit",
 *         type="string",
 *         enum={"Y", "M", "W", "D"},
 *         description="Age unit (Y=Years, M=Months, W=Weeks, D=Days)",
 *         example="Y"
 *     ),
 *     @OA\Property(
 *         property="acclimationlengthUnit",
 *         type="string",
 *         enum={"W", "D"},
 *         description="Acclimation length unit (W=Weeks, D=Days)",
 *         example="W"
 *     ),
 *     @OA\Property(
 *         property="acclimationlength",
 *         type="integer",
 *         description="Acclimation length",
 *         example=2
 *     ),
 *     @OA\Property(
 *         property="clinicalstatus",
 *         type="string",
 *         description="Clinical status",
 *         example="Healthy"
 *     ),
 *     @OA\Property(
 *         property="uid",
 *         type="string",
 *         description="Unique identifier",
 *         example="SUBJ001"
 *     ),
 *     @OA\Property(
 *         property="ownercompany",
 *         type="integer",
 *         description="ID of the owning company",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="createdby",
 *         type="integer",
 *         description="ID of user who created the subject",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="lastupdatedby",
 *         type="integer",
 *         description="ID of user who last updated the subject",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="created_at",
 *         type="string",
 *         format="date-time",
 *         description="Creation date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     ),
 *     @OA\Property(
 *         property="updated_at",
 *         type="string",
 *         format="date-time",
 *         description="Last update date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="EEG",
 *     description="EEG Model",
 *     @OA\Property(
 *         property="id",
 *         type="integer",
 *         description="Unique EEG record ID",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="studyid",
 *         type="integer",
 *         description="ID of the study",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="experimentalconditionid",
 *         type="integer",
 *         description="ID of the experimental condition",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="subjectid",
 *         type="integer",
 *         description="ID of the subject",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="name",
 *         type="string",
 *         description="EEG record name (auto-generated UID)",
 *         example="EEG_001_001"
 *     ),
 *     @OA\Property(
 *         property="filepath",
 *         type="string",
 *         description="Path to the EEG file",
 *         example="/storage/eeg/files/eeg_001.edf"
 *     ),
 *     @OA\Property(
 *         property="ownercompany",
 *         type="integer",
 *         description="ID of the owning company",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="createdby",
 *         type="integer",
 *         description="ID of user who created the EEG record",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="lastupdatedby",
 *         type="integer",
 *         description="ID of user who last updated the EEG record",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="created_at",
 *         type="string",
 *         format="date-time",
 *         description="Creation date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     ),
 *     @OA\Property(
 *         property="updated_at",
 *         type="string",
 *         format="date-time",
 *         description="Last update date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="Dosage",
 *     description="Dosage Model",
 *     @OA\Property(
 *         property="id",
 *         type="integer",
 *         description="Unique dosage ID",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="name",
 *         type="string",
 *         description="Dosage name",
 *         example="Dosage A"
 *     ),
 *     @OA\Property(
 *         property="studyid",
 *         type="integer",
 *         description="ID of the study",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="routeid",
 *         type="integer",
 *         description="ID of the dose route",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="compoundid",
 *         type="integer",
 *         description="ID of the compound",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="level",
 *         type="integer",
 *         description="Dosage level",
 *         example=10
 *     ),
 *     @OA\Property(
 *         property="levelunit",
 *         type="integer",
 *         description="ID of the level unit",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="ownercompany",
 *         type="integer",
 *         description="ID of the owning company",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="createdby",
 *         type="integer",
 *         description="ID of user who created the dosage",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="lastupdatedby",
 *         type="integer",
 *         description="ID of user who last updated the dosage",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="created_at",
 *         type="string",
 *         format="date-time",
 *         description="Creation date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     ),
 *     @OA\Property(
 *         property="updated_at",
 *         type="string",
 *         format="date-time",
 *         description="Last update date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="DoseRoute",
 *     description="Dose Route Model",
 *     @OA\Property(
 *         property="id",
 *         type="integer",
 *         description="Unique dose route ID",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="name",
 *         type="string",
 *         description="Dose route name",
 *         example="Oral"
 *     ),
 *     @OA\Property(
 *         property="ownercompany",
 *         type="integer",
 *         description="ID of the owning company",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="createdby",
 *         type="integer",
 *         description="ID of user who created the dose route",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="lastupdatedby",
 *         type="integer",
 *         description="ID of user who last updated the dose route",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="created_at",
 *         type="string",
 *         format="date-time",
 *         description="Creation date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     ),
 *     @OA\Property(
 *         property="updated_at",
 *         type="string",
 *         format="date-time",
 *         description="Last update date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     )
 * )
 *

 *
 * @OA\Schema(
 *     schema="ExperimentalCondition",
 *     description="Experimental Condition Model",
 *     @OA\Property(
 *         property="id",
 *         type="integer",
 *         description="Unique experimental condition ID",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="dosageid",
 *         type="integer",
 *         description="ID of the dosage",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="studyid",
 *         type="integer",
 *         description="ID of the study",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="timepointid",
 *         type="integer",
 *         description="ID of the time point",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="groupid",
 *         type="integer",
 *         description="ID of the group",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="ownercompany",
 *         type="integer",
 *         description="ID of the owning company",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="lastupdatedby",
 *         type="integer",
 *         description="ID of user who last updated the experimental condition",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="created_at",
 *         type="string",
 *         format="date-time",
 *         description="Creation date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     ),
 *     @OA\Property(
 *         property="updated_at",
 *         type="string",
 *         format="date-time",
 *         description="Last update date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="Group",
 *     description="Group Model",
 *     @OA\Property(
 *         property="id",
 *         type="integer",
 *         description="Unique group ID",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="name",
 *         type="string",
 *         description="Group name",
 *         example="Control Group"
 *     ),
 *     @OA\Property(
 *         property="studyid",
 *         type="integer",
 *         description="ID of the study",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="index",
 *         type="integer",
 *         description="Group index/position",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="ownercompany",
 *         type="integer",
 *         description="ID of the owning company",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="createdby",
 *         type="integer",
 *         description="ID of user who created the group",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="lastupdatedby",
 *         type="integer",
 *         description="ID of user who last updated the group",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="created_at",
 *         type="string",
 *         format="date-time",
 *         description="Creation date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     ),
 *     @OA\Property(
 *         property="updated_at",
 *         type="string",
 *         format="date-time",
 *         description="Last update date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="Target",
 *     description="Target Model",
 *     @OA\Property(
 *         property="id",
 *         type="integer",
 *         description="Unique target ID",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="name",
 *         type="string",
 *         description="Target name",
 *         example="Protein Kinase A"
 *     ),
 *     @OA\Property(
 *         property="accession",
 *         type="string",
 *         description="Target accession number",
 *         example="P12345"
 *     ),
 *     @OA\Property(
 *         property="targetclassid",
 *         type="integer",
 *         description="ID of the target class",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="swissprotid",
 *         type="string",
 *         description="SwissProt ID",
 *         example="SWISS123"
 *     ),
 *     @OA\Property(
 *         property="organism",
 *         type="string",
 *         description="Organism name",
 *         example="Homo sapiens"
 *     ),
 *     @OA\Property(
 *         property="gene",
 *         type="string",
 *         description="Gene name",
 *         example="GENE1"
 *     ),
 *     @OA\Property(
 *         property="ownercompany",
 *         type="integer",
 *         description="ID of the owning company",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="createdby",
 *         type="integer",
 *         description="ID of user who created the target",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="lastupdatedby",
 *         type="integer",
 *         description="ID of user who last updated the target",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="created_at",
 *         type="string",
 *         format="date-time",
 *         description="Creation date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     ),
 *     @OA\Property(
 *         property="updated_at",
 *         type="string",
 *         format="date-time",
 *         description="Last update date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="TimePoint",
 *     description="Time Point Model",
 *     @OA\Property(
 *         property="id",
 *         type="integer",
 *         description="Unique time point ID",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="name",
 *         type="string",
 *         description="Time point name",
 *         example="Baseline"
 *     ),
 *     @OA\Property(
 *         property="studyid",
 *         type="integer",
 *         description="ID of the study",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="index",
 *         type="integer",
 *         description="Time point index/position",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="ownercompany",
 *         type="integer",
 *         description="ID of the owning company",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="createdby",
 *         type="integer",
 *         description="ID of user who created the time point",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="lastupdatedby",
 *         type="integer",
 *         description="ID of user who last updated the time point",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="created_at",
 *         type="string",
 *         format="date-time",
 *         description="Creation date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     ),
 *     @OA\Property(
 *         property="updated_at",
 *         type="string",
 *         format="date-time",
 *         description="Last update date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="TargetClass",
 *     description="Target Class Model",
 *     @OA\Property(
 *         property="id",
 *         type="integer",
 *         description="Unique target class ID",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="name",
 *         type="string",
 *         description="Target class name",
 *         example="Kinase"
 *     ),
 *     @OA\Property(
 *         property="ownercompany",
 *         type="integer",
 *         description="ID of the owning company",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="createdby",
 *         type="integer",
 *         description="ID of user who created the target class",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="lastupdatedby",
 *         type="integer",
 *         description="ID of user who last updated the target class",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="created_at",
 *         type="string",
 *         format="date-time",
 *         description="Creation date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     ),
 *     @OA\Property(
 *         property="updated_at",
 *         type="string",
 *         format="date-time",
 *         description="Last update date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="TargetActivity",
 *     description="Target Activity Model",
 *     @OA\Property(
 *         property="id",
 *         type="integer",
 *         description="Unique target activity ID",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="target_activity",
 *         type="string",
 *         description="Target activity name",
 *         example="Inhibition"
 *     ),
 *     @OA\Property(
 *         property="created_at",
 *         type="string",
 *         format="date-time",
 *         description="Creation date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     ),
 *     @OA\Property(
 *         property="updated_at",
 *         type="string",
 *         format="date-time",
 *         description="Last update date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     )
 * )
 *

 *
 * @OA\Schema(
 *     schema="StudyType",
 *     description="Study Type Model",
 *     @OA\Property(
 *         property="id",
 *         type="integer",
 *         description="Unique study type ID",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="name",
 *         type="string",
 *         description="Study type name",
 *         example="Toxicology Study"
 *     ),
 *     @OA\Property(
 *         property="target_activity",
 *         type="string",
 *         description="JSON array of target activity IDs",
 *         example="[1, 2, 3]"
 *     ),
 *     @OA\Property(
 *         property="ownercompany",
 *         type="integer",
 *         description="ID of the owning company",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="createdby",
 *         type="integer",
 *         description="ID of user who created the study type",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="lastupdatedby",
 *         type="integer",
 *         description="ID of user who last updated the study type",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="created_at",
 *         type="string",
 *         format="date-time",
 *         description="Creation date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     ),
 *     @OA\Property(
 *         property="updated_at",
 *         type="string",
 *         format="date-time",
 *         description="Last update date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     )
 * )
 *

 *

 *

 *

 *
 * @OA\Schema(
 *     schema="SubjectAnalysis",
 *     description="Subject Analysis Model",
 *     @OA\Property(
 *         property="id",
 *         type="integer",
 *         description="Unique subject analysis ID",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="study_id",
 *         type="integer",
 *         description="ID of the associated study",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="eeg_id",
 *         type="integer",
 *         description="ID of the associated EEG",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="analysis_id",
 *         type="integer",
 *         description="ID of the associated analysis",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="subject_id",
 *         type="integer",
 *         description="ID of the associated subject",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="studyversion",
 *         type="integer",
 *         description="Study version number",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="invalid",
 *         type="boolean",
 *         description="Whether the analysis is invalid",
 *         example=false
 *     ),
 *     @OA\Property(
 *         property="filepath",
 *         type="string",
 *         description="Path to the analysis file",
 *         example="/files/analysis/123.pdf"
 *     ),
 *     @OA\Property(
 *         property="ownercompany",
 *         type="integer",
 *         description="ID of the owning company",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="createdby",
 *         type="integer",
 *         description="ID of user who created the subject analysis",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="lastupdatedby",
 *         type="integer",
 *         description="ID of user who last updated the subject analysis",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="created_at",
 *         type="string",
 *         format="date-time",
 *         description="Creation date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     ),
 *     @OA\Property(
 *         property="updated_at",
 *         type="string",
 *         format="date-time",
 *         description="Last update date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="ResultFiles",
 *     description="Result Files Model",
 *     @OA\Property(
 *         property="id",
 *         type="integer",
 *         description="Unique result file ID",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="study_id",
 *         type="integer",
 *         description="ID of the associated study",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="analysis_id",
 *         type="integer",
 *         description="ID of the associated analysis (must be unique)",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="studyversion",
 *         type="integer",
 *         description="Study version number",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="filepath",
 *         type="string",
 *         description="Path to the result file",
 *         example="/ResultFiles/study1/analysis1/file.pdf"
 *     ),
 *     @OA\Property(
 *         property="file",
 *         type="string",
 *         description="Original file name",
 *         example="analysis_result.pdf"
 *     ),
 *     @OA\Property(
 *         property="filesize",
 *         type="integer",
 *         description="File size in bytes",
 *         example=1024000
 *     ),
 *     @OA\Property(
 *         property="ownercompany",
 *         type="integer",
 *         description="ID of the owning company",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="createdby",
 *         type="integer",
 *         description="ID of user who created the result file",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="lastupdatedby",
 *         type="integer",
 *         description="ID of user who last updated the result file",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="created_at",
 *         type="string",
 *         format="date-time",
 *         description="Creation date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     ),
 *     @OA\Property(
 *         property="updated_at",
 *         type="string",
 *         format="date-time",
 *         description="Last update date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="GeneticallyModifiedType",
 *     description="Genetically Modified Type Model",
 *     @OA\Property(
 *         property="id",
 *         type="integer",
 *         description="Unique genetically modified type ID",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="name",
 *         type="string",
 *         description="Name of the genetically modified type (must be unique)",
 *         example="Knockout Mouse"
 *     ),
 *     @OA\Property(
 *         property="ownercompany",
 *         type="integer",
 *         description="ID of the owning company",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="createdby",
 *         type="integer",
 *         description="ID of user who created the genetically modified type",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="lastupdatedby",
 *         type="integer",
 *         description="ID of user who last updated the genetically modified type",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="created_at",
 *         type="string",
 *         format="date-time",
 *         description="Creation date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     ),
 *     @OA\Property(
 *         property="updated_at",
 *         type="string",
 *         format="date-time",
 *         description="Last update date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="Email",
 *     description="Email Model",
 *     @OA\Property(
 *         property="id",
 *         type="integer",
 *         description="Unique email ID",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="user_id",
 *         type="integer",
 *         description="ID of the associated user",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="email",
 *         type="string",
 *         format="email",
 *         description="Email address (must be unique)",
 *         example="user@example.com"
 *     ),
 *     @OA\Property(
 *         property="verified",
 *         type="boolean",
 *         description="Whether the email is verified",
 *         example=false
 *     ),
 *     @OA\Property(
 *         property="confirmed",
 *         type="boolean",
 *         description="Whether the email is confirmed",
 *         example=false
 *     ),
 *     @OA\Property(
 *         property="verificationcode",
 *         type="string",
 *         description="Encrypted verification code",
 *         example="encrypted_code_here"
 *     ),
 *     @OA\Property(
 *         property="createdby",
 *         type="integer",
 *         description="ID of user who created the email",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="lastupdatedby",
 *         type="integer",
 *         description="ID of user who last updated the email",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="created_at",
 *         type="string",
 *         format="date-time",
 *         description="Creation date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     ),
 *     @OA\Property(
 *         property="updated_at",
 *         type="string",
 *         format="date-time",
 *         description="Last update date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="Employee",
 *     description="Employee Model",
 *     @OA\Property(
 *         property="id",
 *         type="integer",
 *         description="Unique employee ID",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="user_id",
 *         type="integer",
 *         description="ID of the associated user",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="is_deleted",
 *         type="boolean",
 *         description="Whether the employee is deleted",
 *         example=false
 *     ),
 *     @OA\Property(
 *         property="created_at",
 *         type="string",
 *         format="date-time",
 *         description="Creation date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     ),
 *     @OA\Property(
 *         property="updated_at",
 *         type="string",
 *         format="date-time",
 *         description="Last update date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="EffectonSleep",
 *     description="Effect on Sleep Model",
 *     @OA\Property(
 *         property="id",
 *         type="integer",
 *         description="Unique effect on sleep ID",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="name",
 *         type="string",
 *         description="Name of the effect on sleep (must be unique)",
 *         example="Improved Sleep Quality"
 *     ),
 *     @OA\Property(
 *         property="createdby",
 *         type="integer",
 *         description="ID of user who created the effect on sleep",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="lastupdatedby",
 *         type="integer",
 *         description="ID of user who last updated the effect on sleep",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="created_at",
 *         type="string",
 *         format="date-time",
 *         description="Creation date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     ),
 *     @OA\Property(
 *         property="updated_at",
 *         type="string",
 *         format="date-time",
 *         description="Last update date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="CompoundSubclass",
 *     description="Compound Subclass Model",
 *     @OA\Property(
 *         property="id",
 *         type="integer",
 *         description="Unique compound subclass ID",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="name",
 *         type="string",
 *         description="Name of the compound subclass (must be unique per company)",
 *         example="Alkyl Halides"
 *     ),
 *     @OA\Property(
 *         property="uid",
 *         type="string",
 *         description="Hashed unique identifier",
 *         example="hashed_uid_here"
 *     ),
 *     @OA\Property(
 *         property="ownercompany",
 *         type="integer",
 *         description="ID of the owning company",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="createdby",
 *         type="integer",
 *         description="ID of user who created the compound subclass",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="lastupdatedby",
 *         type="integer",
 *         description="ID of user who last updated the compound subclass",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="created_at",
 *         type="string",
 *         format="date-time",
 *         description="Creation date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     ),
 *     @OA\Property(
 *         property="updated_at",
 *         type="string",
 *         format="date-time",
 *         description="Last update date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="CompoundClass",
 *     description="Compound Class Model",
 *     @OA\Property(
 *         property="id",
 *         type="integer",
 *         description="Unique compound class ID",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="name",
 *         type="string",
 *         description="Name of the compound class (must be unique per company)",
 *         example="Organic Compounds"
 *     ),
 *     @OA\Property(
 *         property="uid",
 *         type="string",
 *         description="Hashed unique identifier",
 *         example="hashed_uid_here"
 *     ),
 *     @OA\Property(
 *         property="ownercompany",
 *         type="integer",
 *         description="ID of the owning company",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="createdby",
 *         type="integer",
 *         description="ID of user who created the compound class",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="lastupdatedby",
 *         type="integer",
 *         description="ID of user who last updated the compound class",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="created_at",
 *         type="string",
 *         format="date-time",
 *         description="Creation date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     ),
 *     @OA\Property(
 *         property="updated_at",
 *         type="string",
 *         format="date-time",
 *         description="Last update date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="User",
 *     description="User Model",
 *     @OA\Property(
 *         property="id",
 *         type="integer",
 *         description="Unique user ID",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="name",
 *         type="string",
 *         description="User's full name",
 *         example="John Doe"
 *     ),
 *     @OA\Property(
 *         property="username",
 *         type="string",
 *         description="Unique username",
 *         example="johndoe"
 *     ),
 *     @OA\Property(
 *         property="firstname",
 *         type="string",
 *         description="User's first name",
 *         example="John"
 *     ),
 *     @OA\Property(
 *         property="lastname",
 *         type="string",
 *         description="User's last name",
 *         example="Doe"
 *     ),
 *     @OA\Property(
 *         property="password",
 *         type="string",
 *         description="Hashed password",
 *         example="hashed_password_here"
 *     ),
 *     @OA\Property(
 *         property="uid",
 *         type="string",
 *         description="Hashed unique identifier",
 *         example="hashed_uid_here"
 *     ),
 *     @OA\Property(
 *         property="role",
 *         type="integer",
 *         description="User role (1=User, 2=Manager, 3=Researcher, 4=Admin)",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="company_id",
 *         type="integer",
 *         description="ID of the associated company",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="verified",
 *         type="boolean",
 *         description="Whether the user is verified",
 *         example=true
 *     ),
 *     @OA\Property(
 *         property="dob",
 *         type="string",
 *         format="date",
 *         description="Date of birth",
 *         example="1990-01-01"
 *     ),
 *     @OA\Property(
 *         property="createdby",
 *         type="integer",
 *         description="ID of user who created this user",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="lastupdatedby",
 *         type="integer",
 *         description="ID of user who last updated this user",
 *         example=1
 *     ),
 *     @OA\Property(
 *         property="created_at",
 *         type="string",
 *         format="date-time",
 *         description="Creation date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     ),
 *     @OA\Property(
 *         property="updated_at",
 *         type="string",
 *         format="date-time",
 *         description="Last update date",
 *         example="2024-01-01T00:00:00.000000Z"
 *     )
 * )
 */
class SwaggerController extends Controller
{
    // This controller serves only for Swagger documentation
    // No actual methods needed
} 