pipeline {
    options {
        disableRestartFromStage()
    }

    agent none

    environment {
        PIPELINE_VERSION = util.pipelineVersion()
        SOURCE_URL       = 'https://github.com/cultuurnet/udb3-backend'
        REPOSITORY_NAME  = 'uitdatabank-entry-api'
        ECR_REGISTRY     = '757200591793.dkr.ecr.eu-west-1.amazonaws.com'
        ECR_REPOSITORY   = 'uitdatabank/entry-api'
    }

    stages {
        stage('Pre build') {
            steps {
                setBuildDisplayName to: env.PIPELINE_VERSION
                sendBuildNotification()
            }
        }

        stage('Build') {
            parallel {
                stage('Build deb package') {
                    agent { label 'docker' }
                    stages {
                        stage('Build project') {
                            agent {
                                docker {
                                    image 'build_images/php:8.3'
                                    reuseNode true
                                    alwaysPull true
                                }
                            }
                            options { skipDefaultCheckout() }
                            steps {
                                sh label: 'Install composer packages', script: 'composer install --no-dev --ignore-platform-reqs --optimize-autoloader --prefer-dist --no-interaction'
                            }
                        }

                        stage('Build artifact') {
                            agent {
                                docker {
                                    image 'base_images/ruby:2.7'
                                    reuseNode true
                                }
                            }
                            options { skipDefaultCheckout() }
                            environment {
                                GIT_SHORT_COMMIT = util.shortCommitRef()
                                ARTIFACT_VERSION = "${env.PIPELINE_VERSION}" + '+sha.' + "${env.GIT_SHORT_COMMIT}"
                            }
                            steps {
                                sh label: 'Install rubygems', script: 'bundle install --deployment'
                                sh label: 'Build artifact', script: "bundle exec rake build_artifact ARTIFACT_VERSION=${env.ARTIFACT_VERSION}"
                                archiveArtifacts artifacts: "pkg/*${env.ARTIFACT_VERSION}*.deb", onlyIfSuccessful: true
                            }
                        }
                    }
                    post {
                        cleanup {
                            cleanWs()
                        }
                    }
                }

                stage('Build & push docker image') {
                    agent { label 'docker_build' }
                    environment {
                        GIT_SHORT_COMMIT = util.shortCommitRef()
                        IMAGE_URI        = "${env.ECR_REGISTRY}/${env.ECR_REPOSITORY}:${env.PIPELINE_VERSION}"
                    }
                    steps {
                        sh label: 'Build image', script: """
                            docker build \\
                                --tag ${env.IMAGE_URI} \\
                                --tag ${env.ECR_REGISTRY}/${env.ECR_REPOSITORY}:latest \\
                                --label org.opencontainers.image.revision=${env.GIT_SHORT_COMMIT} \\
                                --label org.opencontainers.image.version=${env.PIPELINE_VERSION} \\
                                --label org.opencontainers.image.source=${env.SOURCE_URL} \\
                                --label be.publiq.jenkins.run-url=${env.RUN_DISPLAY_URL} \\
                                .
                        """

                        sh label: 'Push image', script: "docker push ${env.IMAGE_URI}"
                        sh label: 'Push image', script: "docker push ${env.ECR_REGISTRY}/${env.ECR_REPOSITORY}:latest"

                        echo "Pushed: ${env.IMAGE_URI}"
                    }
                    post {
                        cleanup {
                            catchError(
                                buildResult: 'SUCCESS',
                                stageResult: 'UNSTABLE',
                                message: 'Cleanup failed'
                            ) {
                                sh "docker rmi ${env.IMAGE_URI}"
                                sh "docker rmi ${env.ECR_REGISTRY}/${env.ECR_REPOSITORY}:latest"
                                cleanWs()
                            }
                        }
                    }
                }
            }
        }

        stage('Upload artifact') {
            agent any
            options { skipDefaultCheckout() }
            steps {
                copyArtifacts filter: 'pkg/*.deb', projectName: env.JOB_NAME, flatten: true, selector: specific(env.BUILD_NUMBER)
                uploadAptlyArtifacts artifacts: '*.deb', repository: env.REPOSITORY_NAME
                createAptlySnapshot name: "${env.REPOSITORY_NAME}-${env.PIPELINE_VERSION}", repository: env.REPOSITORY_NAME
            }
            post {
                cleanup {
                    cleanWs()
                }
            }
        }

        stage('Deploy to development') {
            agent any
            options { skipDefaultCheckout() }
            environment {
                APPLICATION_ENVIRONMENT = 'development'
            }
            steps {
                publishAptlySnapshot snapshotName: "${env.REPOSITORY_NAME}-${env.PIPELINE_VERSION}", publishTarget: "${env.REPOSITORY_NAME}-${env.APPLICATION_ENVIRONMENT}", distributions: ['focal', 'noble']
            }
        }

        stage('Deploy to acceptance') {
            agent any
            options { skipDefaultCheckout() }
            environment {
                APPLICATION_ENVIRONMENT = 'acceptance'
            }
            stages {
                stage('Publish snapshot / promote docker image') {
                    parallel {
                        stage('Publish snapshot') {
                            steps {
                                publishAptlySnapshot snapshotName: "${env.REPOSITORY_NAME}-${env.PIPELINE_VERSION}", publishTarget: "${env.REPOSITORY_NAME}-${env.APPLICATION_ENVIRONMENT}", distributions: ['focal', 'noble']
                            }
                        }
                        stage('Promote docker image') {
                            steps {
                                promoteDockerImage repository: env.ECR_REPOSITORY, sourceTag: env.PIPELINE_VERSION, targetTag: env.APPLICATION_ENVIRONMENT
                            }
                        }
                    }
                }
                // The web node runs the database migrations, so it goes first
                stage('Deploy to web node') {
                    steps {
                        triggerDeployment nodeName: 'uitdatabank-web-acc02'
                    }
                }
                stage('Deploy to docker and rdf nodes') {
                    parallel {
                        stage('Deploy to entry-api node (docker)') {
                            steps {
                                triggerDeployment nodeName: 'uitdatabank-entry-api-docker-acc01', timeout: 600
                            }
                        }
                        stage('Deploy to rdf node') {
                            steps {
                                catchError(buildResult: 'SUCCESS', stageResult: 'FAILURE') {
                                    triggerDeployment nodeName: 'uitdatabank-rdf-acc02'
                                }
                            }
                        }
                    }
                }
            }
            post {
                always {
                    sendBuildNotification to: '#upw-ops', message: "Pipeline <${env.RUN_DISPLAY_URL}|${util.getJobDisplayName()} [${currentBuild.displayName}]>: deployed to *${env.APPLICATION_ENVIRONMENT}*"
                }
            }
        }

        stage('Run acceptance tests') {
            when {
                expression { params.RUN_ACCEPTANCE_TESTS }
            }
            agent any
            steps {
                build job: 'uitdatabank-acceptance-tests', wait: true
            }
        }

        stage('Deploy to testing') {
            agent any
            options { skipDefaultCheckout() }
            environment {
                APPLICATION_ENVIRONMENT = 'testing'
            }
            stages {
                stage('Publish snapshot / promote docker image') {
                    parallel {
                        stage('Publish snapshot') {
                            steps {
                                publishAptlySnapshot snapshotName: "${env.REPOSITORY_NAME}-${env.PIPELINE_VERSION}", publishTarget: "${env.REPOSITORY_NAME}-${env.APPLICATION_ENVIRONMENT}", distributions: ['focal', 'noble']
                            }
                        }
                        stage('Promote docker image') {
                            steps {
                                promoteDockerImage repository: env.ECR_REPOSITORY, sourceTag: env.PIPELINE_VERSION, targetTag: env.APPLICATION_ENVIRONMENT
                            }
                        }
                    }
                }
                // The web node runs the database migrations, so it goes first
                stage('Deploy to web node') {
                    steps {
                        triggerDeployment nodeName: 'uitdatabank-web-test02'
                    }
                }
                stage('Deploy to docker and rdf nodes') {
                    parallel {
                        stage('Deploy to entry-api node (docker)') {
                            steps {
                                triggerDeployment nodeName: 'uitdatabank-entry-api-docker-test01', timeout: 600
                            }
                        }
                        stage('Deploy to rdf node') {
                            steps {
                                catchError(buildResult: 'SUCCESS', stageResult: 'FAILURE') {
                                    triggerDeployment nodeName: 'uitdatabank-rdf-test02'
                                }
                            }
                        }
                    }
                }
            }
            post {
                always {
                    sendBuildNotification to: '#upw-ops', message: "Pipeline <${env.RUN_DISPLAY_URL}|${util.getJobDisplayName()} [${currentBuild.displayName}]>: deployed to *${env.APPLICATION_ENVIRONMENT}*"
                }
            }
        }

        stage('Deploy to production') {
            agent any
            options { skipDefaultCheckout() }
            environment {
                APPLICATION_ENVIRONMENT = 'production'
            }

            steps {
                publishAptlySnapshot snapshotName: "${env.REPOSITORY_NAME}-${env.PIPELINE_VERSION}", publishTarget: "${env.REPOSITORY_NAME}-${env.APPLICATION_ENVIRONMENT}", distributions: ['focal', 'noble']
                triggerDeployment nodeName: 'uitdatabank-web-prod02'
                catchError(buildResult: 'SUCCESS', stageResult: 'FAILURE') {
                    triggerDeployment nodeName: 'uitdatabank-rdf-prod02'
                }
            }
            post {
                always {
                    sendBuildNotification to: '#upw-ops', message: "Pipeline <${env.RUN_DISPLAY_URL}|${util.getJobDisplayName()} [${currentBuild.displayName}]>: deployed to *${env.APPLICATION_ENVIRONMENT}*"
                }
                cleanup {
                    cleanupAptlySnapshots repository: env.REPOSITORY_NAME
                }
            }
        }

        stage('Tag release') {
            options { skipDefaultCheckout() }

            agent any
            steps {
                copyArtifacts filter: 'pkg/*.deb', projectName: env.JOB_NAME, flatten: true, selector: specific(env.BUILD_NUMBER)
                tagRelease commitHash: artifact.metadata(artifactFilter: '*.deb', field: 'git-ref')
            }
            post {
                cleanup {
                    cleanWs()
                }
            }
        }
    }

    post {
        always {
            sendBuildNotification()
        }
    }
}
